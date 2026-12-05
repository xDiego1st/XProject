# Performance Audit — Masalah Terbukti vs. Potensi Risiko

> [!NOTE]
> **Pembaruan Pasca Stage 2 & Campaign M6/M8 (5 Desember 2026):** Seluruh bottleneck terbukti pada Bagian 2A & 2B di bawah telah **DISELESAIKAN & DIUKUR ULANG**:
> - **M6 Backend Memoization & Query Optimization (SQLite `:memory:` Benchmark):**
>   - `User::highestRoleLevel()` + `isAdministrativeUser()` (`50×` loop): SQL query **`54 -> 4` (`-92.6%`)**, median latency **`9.592 -> 5.041 ms` (`-47.4%`)**, alloc mem `-89.2%`.
>   - `StatusRegistry::getConfig()` (`100×` lookup): SQL query **`200 -> 1` (`-99.5%`)**, median latency **`20.266 -> 0.939 ms` (`-95.4%`, `21.6×` lebih cepat)**.
>   - `FormSubmissionService::submit()` (`10` submissions + SOP): SQL query **`661 -> 201` (`-69.6%`)**, median latency **`70.330 -> 24.857 ms` (`-64.7%`)** via `ensureSyncedSopDefinition()` versi-keyed.
>   - `FormSubmissions` & `UnifiedAuditExplorer`: single-pass `GROUP BY` / ANSI SQL `CASE WHEN`, penghapusan `with('actor')` tak terpakai, serta **`0` DB query** saat initial shell `!$this->readyToLoad` pada `UnifiedAuditExplorer`.
> - **M8 Frontend Bundle & Dead Asset Optimization (`npm run build` Vite `v8.4.1`):**
>   - `public/build/assets/` turun dari **`41` file / `8.06 MB`** ke **`26` file / `3.64 MB` (`3,818,523` bytes, `-54.8%` / `-4.42 MB`)**; `manifest.json` `7.70 kB -> 4.99 kB`; `vendor-*.css` **`1,246.44 kB`** (`gzip: 195.90 kB`, bebas Trezo & `themify-icons`, `0` warning `lightningcss`); `app-*.css` **`245.46 kB`** (`gzip: 38.18 kB`); `app-*.js` **`205.93 kB`** (`gzip: 55.59 kB`); dan **857 berkas statis/legacy mati** (`-73.23 MB` incl. `public/assets/`) telah dibersihkan aman dengan `0` referensi tersisa.

## 1. Tujuan & Ruang Lingkup
Dokumen ini membedakan secara tegas antara **masalah performa yang terbukti dari analisis kode/aset aktual** dengan **potensi risiko yang memerlukan profiling beban produksi** (karena audit ini tidak mengakses server/DB produksi).

---

## 2. Masalah Performa Terbukti (*Confirmed Bottlenecks & OOM Risks*)

### A. Backend, Database & Memory (OOM)
| Area | Bukti Kode | Masalah Terbukti | Dampak Skala |
| :--- | :--- | :--- | :--- |
| **Hot-Path Authz N+1** | `app/Models/User.php:490-504` + `PlatformCoreServiceProvider.php:142` | `User::highestRoleLevel()` selalu mengeksekusi query `$this->roles()->max('level')` meski relasi `roles` sudah di-eager-load, dan dipanggil pada `Gate::before()`. | Menambah query DB berulang pada hampir setiap pengecekan Policy/Gate. |
| **Un-cached Sidebar Setting Query** | `app/Platform/Iam/IamSetting.php:59-67` + `SidebarService.php:287` | `IamSetting::get()` mengeksekusi `SELECT * FROM iam_settings WHERE key = ?` tanpa cache di setiap render sidebar. | Overhead query pada setiap request halaman admin. |
| **Bulk Action RAM Violation** | `app/Platform/UI/Traits/WithBulkAction.php:169-183,219` | Mode `ALL_MATCHING` memanggil `$allQuery->pluck($keyColumn)` ke memori dan menserialisasi seluruh array ID ke payload `BulkLogicActionJob`. | OOM / kegagalan batas payload queue saat data > 50k–100k baris. |
| **Flysystem Bridge RAM Buffering** | `app/Platform/Storage/StorageFilesystemBridge.php:134-147,215-223` | `readStream()` menyangga seluruh isi berkas ke RAM dengan `ob_start()`; `fileSize()` mengunduh penuh berkas hanya untuk `strlen()`. | OOM saat membaca backup atau file besar dari S3/Google Drive. |
| **Storage Unused Asset OOM** | `app/Services/System/StorageService.php:1268-1301` | Membaca seluruh file sumber + `DB::table('users')->get()` + `web_settings` dan menyatukannya menjadi satu string `$corpus` di RAM. | OOM pada tabel `users` skala menengah-besar. |
| **Audit Archive RAM 4× & Loop Delete** | `app/Platform/Audit/AuditArchiveService.php:112-117,142-149` | `file_get_contents()` + `gzencode()` + `base64_encode()` + `Crypt::encryptString()` di RAM lalu `$row->delete()` satu per satu (memindai seluruh partisi PG karena PK komposit). | OOM & lock/I/O berat saat arsip partisi bulanan berukuran besar. |
| **Notification N+1 & JSON Scan** | `NotificationOrchestrator.php`, `Notification.php:173-180`, `0001_01_05` | 3 query sinkron per `user x channel` saat kirim; `getUserNamesAttribute()` menjalankan query per baris; `scopeVisibleFor()` melakukan `whereJsonContains` pada kolom `JSON` (bukan `JSONB`) tanpa GIN index. | Latency lonjakan saat siaran notifikasi & sequential scan setiap muat inbox. |
| **Missing Critical FK Indexes (PG)** | `form_submission_values.submission_id`, `service_catalogs.*`, `form_sections/fields`, `scheduled_task_logs.created_at` | PostgreSQL tidak membuat indeks otomatis untuk kolom FK. | Full table scan pada form dinamis, layanan, dan pruning log. |
| **Unbounded Table Growth** | `web_analytics_visits`, `db_monitor_snapshots`, `db_slow_query_logs`, `password_reset_otps`, `notification_deliveries`, `import_staging_rows` | `model:prune` tidak memindai `app/Extensions/*/Models/`, `visitors:prune` tak dijadwalkan, dan 5 tabel lainnya tanpa `MassPrunable`. | Pembengkakan disk & degradasi indeks progresif seiring waktu. |
| **In-Memory Export & Eager User Load** | `ExportFormSubmissionsJob.php`, `CleanUserRolesCommand.php:52`, `OrganizationUnit.php:120-122` | `ExportFormSubmissionsJob` memakai PhpSpreadsheet in-memory (bukan `StreamingXlsxWriter`); `CleanUserRolesCommand` memuat seluruh `User::with('roles')->get()`. | OOM pada dataset besar. |

### B. Frontend, Livewire & Asset Delivery
| Area | Bukti Kode / Aset | Masalah Terbukti | Dampak Pengguna |
| :--- | :--- | :--- | :--- |
| **Global Unconditional `wire:poll.15s`** | `resources/views/livewire/notification-component.blade.php:1` (dimuat di `partials/header.blade.php:166`) | Menembak request Livewire + query `Notification::visibleFor()` tiap **15 detik** di setiap tab admin (tanpa `.visible`), padahal Echo/Reverb sudah terpasang! | Beban DB & PHP-FPM konstan berlipat ganda seiring jumlah tab admin terbuka. |
| **Payload Awal Admin ~7,5 MB** | `vendor.css` (1,7 MB = **DashLite + Trezo**), `app.css` (194 KB), `app.js` (192 KB), `partials/scripts.blade.php` (**30 tag `<script>` = 5,30 MB**) | Memuat dua tema penuh + 6 icon font + library tak terpakai (TinyMCE 862 KB, FullCalendar 685 KB, JSVectorMap 133 KB, Quill dimuat **2×–3×**!); bahkan `/login` ikut mengunduh `vendor.css` 1,7 MB! | FCP/LCP lambat drastis terutama pada jaringan mobile/seluler. |
| **Progressive Shimmer Belum Merata** | 25/58 routed page memakai `WithProgressiveDeferredLoad` (**43,1%**); `HasShimmerPlaceholder` **0/90** | 33 halaman admin berat (termasuk `TableUserList`, `PageNotifikasiList`, `PageUserDetail`, 12/14 halaman IAM) masih memuat data secara sinkron saat initial mount. | Melanggar target App-Shell `<50ms` / `<=5` query. |
| **Cache-Busting Anti-Pattern & Disk Bloat** | `user-form-modal.blade.php:34` & `service-schema-builder.blade.php:431` (`?v='.time()`); `public/` = **121 MB** | `?v=time()` menonaktifkan cache browser pada setiap render; `public/` menyimpan 46 MB gambar/video template & 32 MB foto legacy survey. | Bandwidth terbuang & repositori/deploy berat. |
| **Dual Tooltip Supervisor & Hook Duplikat** | `partials/scripts.blade.php:202-329,368-385` vs `layouts/base.blade.php:600-686` | Dua inisialisasi tooltip saling bertabrakan (`hover` vs `hover focus`) & pendaftaran hook Livewire berganda. | Overhead DOM & bug UI tooltip macet. |

---

## 3. Potensi Risiko yang Memerlukan Profiling Runtime (Staging / Produksi)

1. **Contention Rantai HMAC Audit (`RecordAuditEventJob.php:54-123`):** Setiap penulisan audit dalam satu bulan diserialisasi lewat 1 kunci global `Cache::lock("audit:hmac_chain:{YYYY-MM}")` + `SELECT ... FOR UPDATE`. Pada throughput tinggi (>50–100 audit/detik), ini berpotensi menjadi *bottleneck* utama antrean `audit` — perlu load-test & pertimbangan batch-chaining atau sharding stream.
2. **PostgreSQL OLTP Tuning (Catatan dari Audit DB Terdahulu):** Pada produksi PostgreSQL ber-NVMe, pastikan `random_page_cost = 1.1`, `jit_above_cost = 500000` (mencegah JIT overhead pada query OLTP kecil), aktifkan `pg_stat_statements`, jalankan `ANALYZE` setelah bulk import, serta hindari `OFFSET` dalam pada halaman > 500 (pertimbangkan keyset pagination untuk audit explorer).
3. **Unclamped `per_page` pada API (`UserController::index`, `RoleController::usersByRole`):** Client API dapat meminta `?per_page=100000` dan memicu lonjakan memori/latency.
4. **Polling Tanpa `.visible` di 5 Monitor Admin:** `BackupCenter` (15s), `DatabaseMonitor` (30s), `SchedulerMonitor` (30s), `SystemManagementCenter` (30s), dan `StorageCenter` (60s) tetap melakukan polling saat tab berada di latar belakang.

---

## 4. Dokumen Terkait
- [Database Data Integrity & Indexes](../database/data-integrity.md)
- [Code Quality Audit](code-quality.md)
- [Standards: Progressive Shimmer & Query Performance](../standards/07-Progressive-Shimmer-And-Admin-Performance-PRD.md)
