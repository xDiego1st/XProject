# 14 — Comprehensive Risk Assessment & Mitigation Matrix (`20` Risks)

**Status:** `Target State` Engineering Risk Governance  
**Skala Penilaian:** Probability (`Low`, `Medium`, `High`) · Impact (`Low`, `Medium`, `High`, `Critical`) · Severity (`Low`, `Medium`, `High`, `Critical`)

---

## 1. Perhatian Khusus: Risiko Penghapusan CSS, JavaScript & Rute Bersama (Public Cleanup)

Audit mendalam pada `02-repository-audit.md` membuktikan bahwa penghapusan folder/aset publik secara naif memiliki **probabilitas tinggi (`High`) dan dampak kritis (`Critical`)** karena adanya penyilangan berkas di repositori saat ini:

1. **MapLibre di dalam `public/front-assets/`**: Berkas `maplibre-gl.css`, `maplibre-gl.js`, dan `map-picker-v2.js` diletakkan di dalam folder `public/front-assets/` tetapi dimuat langsung oleh layout Admin (`layouts/base.blade.php`, `partials/scripts.blade.php`) dan komponen Dynamic Form (`map-picker-v2.blade.php`).
2. **Komponen `<x-custom.forms.public-select2>`**: Dipanggil pada baris 571 di `dinamis-field.blade.php` dan bergantung pada 150 baris aturan CSS di bagian bawah `resources/css/custom-style-public.css`.
3. **Editor Quill (`quill-editor.js`, `quill.snow.css`)**: Terlihat seperti aset CMS artikel berita, tetapi digunakan aktif oleh halaman Admin `WebSettings` untuk pengeditan Syarat & Ketentuan serta Kebijakan Privasi.
4. **Redirect Hardcoded ke `route('public.home')` & `route('public.faq.index')`**: Dipanggil oleh `LoginResponse`, `LogoutResponse`, `RestrictDashboardForUserRole`, dan `auth/login.blade.php`.

**Protokol Mitigasi Wajib (Zero-Regression Asset Cleanup Protocol):**
- **Langkah 1 (Relokasi Sebelum Hapus)**: Pindahkan ketiga berkas MapLibre ke `public/assets/vendor/maplibre/`, perbarui seluruh referensi Blade, dan ganti baris 571 `dinamis-field.blade.php` ke `<x-custom.forms.select2>`.
- **Langkah 2 (Pemutusan Rute sebelum Hapus View)**: Perbarui `LoginResponse`, `LogoutResponse`, `RestrictDashboardForUserRole`, `routes/web.php`, `scripts/lib/identity_replacer.py`, dan `auth/login.blade.php` sebelum menghapus kelas `App\Livewire\Public\*`.
- **Langkah 3 (Verifikasi Build & HTTP Crawl)**: Jalankan `npm run build` dan `TEST-003` untuk memverifikasi 0 error Vite manifest dan 0 HTTP 404 pada seluruh aset halaman Auth & Admin.

---

## 2. Matriks Risiko Menyeluruh (`RSK-001` s/d `RSK-020`)

| Risk | Probability | Impact | Severity | Mitigation |
|---|---|---|---|---|
| **`RSK-001` Terhapusnya CSS/JS Bersama saat Public Website Cleanup** (`maplibre`, `select2`, `quill`, `@tailwindcss/typography`) | High | Critical | **Critical** | Jalankan *Zero-Regression Asset Cleanup Protocol* 3-langkah di atas; pertahankan `quill` dan `@tailwindcss/*`; verifikasi otomatis dengan `TEST-003`. |
| **`RSK-002` Regresi Redirect Login/Logout akibat Penghapusan `public.home`** | High | Critical | **Critical** | Perbarui `LoginResponse`, `LogoutResponse`, dan `RestrictDashboardForUserRole` terlebih dahulu agar mengarah ke `route('login')` / `config('platform.home_redirect')` / `/account/profile`. |
| **`RSK-003` Kebocoran Coupling Bisnis SIDAK ke Platform Core** (`OpdScopeResolver`, `IntelligentRegionResolver`, `WALIKOTA`, `KkAnggota`) | High | High | **Critical** | Jangan pernah menyalin file mentah dari `SIDAK`; gunakan kontrak IoC (`SchedulerTaskInterrupted` event, `LookupReconciliationInterface`) dan pasang gate CI `TEST-002` (*Zero-Domain-Contamination*). |
| **`RSK-004` Regresi Hak Akses saat Transisi Skala Role & Penyatuan Split-Brain IAM** | Medium | Critical | **High** | Standarkan skala `0–100` di satu sumber kebenaran (`RolesSeeder` + `config/roles.php`), ganti seluruh cek `level >= 4` di Policy dengan permission eksplisit, dan uji paritas dengan `IamSimulator` (`TEST-005`). |
| **`RSK-005` Kegagalan Cache IAM pada Lingkungan Non-Redis (`Cache::tags`)** | High | High | **High** | Hapus 100% penggunaan `Cache::tags` di IAM & Feature Flags; gunakan kunci cache ber-versi (`iam:v{ver}:u:{id}`) dan uji pada driver `array`, `file`, `database`, dan `redis`. |
| **`RSK-006` Ketidakcocokan Skema & Kueri Antar-DBMS (PostgreSQL vs MySQL/SQLite)** | Medium | High | **High** | Gunakan Schema Builder standar (`$table->json()`), hindari operator `ilike` / cast `::bigint` / `COUNT(*) FILTER` mentah di luar adapter khusus PG (`DatabaseInspectorDriverInterface`), dan jalankan CI ganda SQLite + PostgreSQL (`TEST-001`). |
| **`RSK-007` Kerusakan Submission Historis akibat Perubahan Skema Dynamic Form** | High | Critical | **Critical** | Terapkan tabel immutable `form_versions` (`schema_snapshot` JSON) dan kunci setiap `form_submissions` ke `form_version_id` saat dibuat, serta ubah `saveSchema()` menjadi *upsert* berbasis UUID stabil (`TEST-010`). |
| **`RSK-008` Duplikasi Pengiriman Pesan Notifikasi (Email / WhatsApp) saat Job Retry** | Medium | High | **High** | Gunakan kunci deduplikasi SHA-256 `idempotency_key` di `NotificationOrchestrator`, eksekusi setelah transaksi commit (`afterCommit`), dan lewati penerima yang sudah berstatus `'sent'` saat retry kampanye (`TEST-011`). |
| **`RSK-009` Pembekuan Redis & Kemacetan Antrean pada Beban Tinggi** | Medium | High | **High** | Ganti seluruh pemanggilan `$redis->keys(...)` dengan kursor `SCAN`, pisahkan antrean prioritas (`otp`/`critical` vs `exports`/`imports`), dan jalankan `scheduler-tasks:reconcile` untuk pemulihan pekerja mati. |
| **`RSK-010` Kebocoran Berkas Privat, TTD, Ekspor Data & Kredensial Cloud Storage** | Medium | Critical | **Critical** | Ubah disk default dokumen/ekspor/TTD ke `'local'`/`'private'`, sajikan via `URL::temporarySignedRoute` dengan `MediaPolicy` *fail-closed*, larang `.svg`, dan jangan pernah meng-hydrate `client_secret` ke properti publik Livewire (`TEST-009`). |
| **`RSK-011` Pertumbuhan Tak Terkendali pada Tabel Audit Log & Telemetri** | High | Medium | **High** | Gunakan partisi rentang bulanan pada `system_audit_logs` (PostgreSQL), jadwalkan `audit:archive` terenkripsi harian di `routes/console.php`, dan terapkan `MassPrunable` pada `scheduled_task_logs`, `db_slow_query_logs`, serta `password_reset_otps`. |
| **`RSK-012` Overhead Performa akibat Pemantauan Sistem & Log Kunjungan** | Medium | Medium | **Medium** | Throttle update `users.last_seen` ke 5 menit sekali, batasi perekaman slow query maksimal 50 sampel/menit dengan guard anti-rekursi, dan matikan pencatatan `LogVisits` sinkron pada request `/livewire/*` & `/api/*` (`NFR-PERF-004`). |
| **`RSK-013` Admin Terkunci Sendiri (*Self-Lockout*) saat Mengaktifkan Maintenance Mode / IP Firewall** | Medium | High | **High** | Tampilkan & salin URL *bypass secret* ke sesi admin sebelum menjalankan `down`, serta selalu kecualikan IP *allowlist* darurat dan sesi admin aktif saat mengaktifkan aturan firewall. |
| **`RSK-014` Kerentanan RCE / Manipulasi State pada Komponen Livewire Admin** | Medium | Critical | **Critical** | Pasang `#[Locked]` pada seluruh ID/flag sensitif, panggil `$this->authorize()` di setiap method aksi publik, terapkan *allowlist* perintah pada `SchedulerMonitor`, dan pindahkan `laravel/tinker` ke `require-dev` (`TEST-006`). |
| **`RSK-015` *Circular Dependency* Antar-Modul Platform & Ekstensi** | Medium | Medium | **Medium** | Tegakkan arsitektur 4-lapis searah (`05-dependency-mapping.md`), gunakan event domain & registry IoC (`RegisteredFileManifestRegistry`, `SidebarCounterRegistry`), dan kunci dengan tes arsitektur otomatis (`NFR-MAIN-001`). |
| **`RSK-016` *Overengineering* yang Membuat ProjectStarter Sulit Dipakai Proyek Kecil** | Medium | High | **High** | Gunakan *Domain-Separated Modular Monolith* satu repo (bukan puluhan paket Composer terpisah), tolak modul analitik BI/GIS/OPD berat ke Category C, dan sediakan sakelar on/off sederhana di `config/platform.php`. |
| **`RSK-017` Ketidakcocokan Bootstrap Struktur Laravel 13 & PHP 8.5** | Low | Medium | **Medium** | Dokumentasikan transisi bersih ke konvensi PHP 8.5 tanpa *dynamic properties* (`$dynamicFilterValues` pada `WithTableFilter`) dan konsolidasi penjadwalan di `routes/console.php`. |
| **`RSK-018` Konflik Dependensi Paket Frontend / Backend (CSS Cascade Bootstrap vs Tailwind)** | Medium | Medium | **Medium** | Jaga aturan isolasi gaya (`vendor.css` vs `app.css`), gunakan compound selector `.badge.<custom>` dengan `!important` untuk lencana, dan hapus paket ganda/mati (`motion`, `mcp-postgres-server`, `laravel-notify` jika tidak dipakai). |
| **`RSK-019` Kegagalan Semu (*Silent Failure*) pada Backup & Cloud OAuth** | High | Critical | **Critical** | Hapus pembuatan file dummy 17 byte di `UploadBackupToCloudJob`, gunakan `spatie/laravel-backup` dengan verifikasi ukuran > 0 & SHA-256, serta perbaiki penyimpanan `token_expires_at` pada `GoogleDriveProvider` (`TEST-008`, `TEST-009`). |
| **`RSK-020` Risiko Tidak Sengaja Mengubah Repositori atau Database Produksi `SIDAK`** | Low | Critical | **High** | Seluruh pekerjaan pengembangan dilakukan eksklusif di workspace `ProjectStarter` dengan basis data lokal terisolasi, tanpa remote Git ke `SIDAK`, dan tanpa skrip sinkronisasi ke `SIDAK`. |
