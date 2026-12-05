# 15 — Master Acceptance Criteria, Governance Decisions & Open Questions

**Status:** Final Platform Sign-Off Gate

---

## 1. Kriteria Penerimaan Tingkat Platform (*Master Release Gate*)

Implementasi modernisasi `ProjectStarter v2.0` dinyatakan **Selesai dan Siap Rilis (*Production-Ready Platform Foundation*)** hanya apabila seluruh 10 gerbang verifikasi berikut lulus 100%:

### Gate 1 — Public Website Cleanup & Presentation Separation (`FR-CLN`, Bagian 7.5)
- [ ] Tidak ada lagi *marketing landing page* bawaan, layout `public.blade.php`, komponen `Livewire\Public\*`, `Livewire\System\Public\*`, maupun tabel `public_*`.
- [ ] Tidak ada *dead CSS* (`custom-style-public.css`), *dead JS* (`article-index-manager.js`, `partner-sortable.js`, `slug-manager.js`, `armada-tracker.js`), aset template `public/front-assets/*`, atau dependensi NPM mati (`motion`, `mcp-postgres-server`).
- [ ] Aset bersama yang dibutuhkan Admin/Form (`maplibre-gl.*`, `map-picker-v2.js`, `quill.*`, `<x-custom.forms.select2>`) tetap berfungsi 100% tanpa HTTP 404.
- [ ] Rute `/` serta alur `Login`, `Logout`, `2FA`, dan `Admin Dashboard` berjalan mulus tanpa `RouteNotFoundException`.
- [ ] Proyek turunan dapat membuat halaman publik di `resources/views/` dan `routes/web.php` tanpa membongkar kode `Platform Core`.

### Gate 2 — Zero Domain Contamination (`FR-CLN-005`, `TEST-002`)
- [ ] Pemindaian statis otomatis pada `app/`, `config/`, `database/`, `resources/`, dan `routes/` menghasilkan **0 kecocokan** untuk identitas spesifik `SIDAK`, `SELARAS`, `UPT PAL`, `LLTT`, `PDAM`, `SIMBG`, `PATEN`, `sso-auth-pku`, `Pekanbaru`, `WALIKOTA`, `ADMIN-OPD`, `ADMIN-KECAMATAN`, dan `ADMIN-KELURAHAN`.
- [ ] Tidak ada satu pun alamat email pribadi developer, nomor telepon pribadi, kredensial, API key, maupun data warga yang tertanam di kode, seeder, atau dokumentasi.

### Gate 3 — Authentication, Neutral Users & Single-Engine IAM (`FR-AUT`, `FR-IAM`)
- [ ] Akun berstatus nonaktif (`status_account = 0`) atau terkunci (`locked_until > now()`) ditolak konsisten pada Web, API, dan sesi berjalan.
- [ ] Registrasi publik dan verifikasi email dapat diaktifkan/dinonaktifkan cukup melalui konfigurasi tanpa mengedit kode sumber.
- [ ] Tabel `users` bersih dari kolom NIK/Wilayah/OPD; role awal netral (`SUPER-ADMIN=100, ADMIN=80, MANAGER=50, USER=10`); hasil evaluasi Gate runtime identik 100% dengan `IamSimulator` pada semua driver cache (tanpa `Cache::tags`).

### Gate 4 — Security Hardening & Immutable Unified Audit (`FR-SEC`, `FR-ACT`, `NFR-SEC`)
- [ ] Seluruh celah `AUD-SEC-01` s/d `AUD-SEC-09` tertutup dan tervalidasi oleh `TEST-006` (0 RCE `SchedulerMonitor`, 0 upload Base64/SVG berbahaya, 0 IDOR sesi/token/import, `#[Locked]` aktif, `MediaPolicy` & `SecureProfilePhoto` *fail-closed*).
- [ ] ke-18 kebijakan keamanan di `IamSecuritySetting` benar-benar ditegakkan saat *runtime*.
- [ ] Buku besar tunggal `system_audit_logs` mencatat aktivitas lintas modul secara asinkron dengan `correlation_id`, redaksi otomatis `[REDACTED]` untuk seluruh rahasia, rantai integritas HMAC valid, dan **tanpa fitur `TRUNCATE`/hapus log di UI**.

### Gate 5 — System Center, Async Tasks, Cloud Storage & Notifications (`FR-SYS`, `FR-STO`, `FR-NOT`)
- [ ] `SystemHealthService` menampilkan metrik riil (tanpa `rand()`), `DatabaseMonitor` berjalan di balik abstraksi driver tanpa memanggil `Cache::flush()`, dan `QueueMonitor` + `GlobalSchedulerTaskDock` berjalan menggunakan Redis `SCAN` bebas coupling OPD.
- [ ] `BackupCenter` menghasilkan arsip `spatie/laravel-backup` terenkripsi AES-256 dengan verifikasi checksum SHA-256 (0 file `'dummy backup data'`).
- [ ] `CloudStorageCenter` mendukung `Local`, `S3/MinIO`, dan `GoogleDrive` (dengan refresh `token_expires_at` otomatis & validasi `state` CSRF), serta `RegisteredFileManifestRegistry` melindungi tanda tangan/logo aktif dari karantina yatim.
- [ ] `NotificationOrchestrator` mengirim ke `In-App`, `Email`, `WhatsApp`, dan `Reverb` secara idempoten dengan menghormati preferensi pengguna.

### Gate 6 — Dynamic Form Engine v2 & Configurable Extensions (`FR-FRM`, `FR-EXT`)
- [ ] Menyimpan ulang formulir di `ServiceSchemaBuilder` mempertahankan 100% aturan validasi dan *conditional logic*; menerbitkan versi baru membekukan `form_versions` tanpa merusak submission versi sebelumnya.
- [ ] `WorkflowService` mengeksekusi tahapan persetujuan multi-peran murni dari konfigurasi database tanpa kelas spesifik wilayah/survei.
- [ ] `UniversalImportWizard` dan `StreamingXlsxWriter` memproses file besar secara streaming di disk privat dengan sanitasi injeksi formula aktif.

### Gate 7 — Dual-Theme UX, Performance & Fresh Installation (`UI-*`, `NFR-PERF-*`, `TEST-001`, `TEST-012`)
- [ ] Seluruh halaman inti mematuhi *5 Quad-Ancestor Dark Mode* tanpa kebocoran latar putih, mematuhi anggaran query *App-Shell* (`<= 5` query awal), dan bebas N+1 query.
- [ ] `php artisan migrate:fresh --seed`, `npm run build`, `./vendor/bin/phpunit`, dan `./scripts/create-project.sh --dry-run` lulus 100% pada instalasi baru yang berdiri sendiri (baik SQLite maupun PostgreSQL).

---

## 2. Register Keputusan Arsitektur Terkunci (`Confirmed Decisions` Hasil Sesi `/grill-me`)

Seluruh pertanyaan terbuka dan cabang desain arsitektur telah diklarifikasi dan disepakati bersama pemilik produk menjadi **16 Keputusan Terkunci (`Confirmed Decision` — 0 Open Questions tersisa)**:

| ID | Topik Keputusan | Status | Keputusan Final yang Dikunci |
|---|---|---|---|
| `DEC-01` | **Identitas Repositori & Baseline Migrasi** | `Confirmed` | `XProject` adalah repositori mandiri yang terpisah penuh dari `ProjectStarter` lama maupun `SIDAK`, menggunakan *clean-slate squashed baseline migrations* dari nol. |
| `DEC-02` | **Perilaku Rute `/` & Shell Role `USER`** | `Confirmed` | `GET /` otomatis redirect ke `/login` (guest) atau `/dashboard` (auth). Middleware `RestrictDashboardForUserRole` dihapus total sehingga semua role (termasuk `USER`) masuk ke satu *Adaptive Dashboard Shell* (`/dashboard`) sesuai permission & menu masing-masing. |
| `DEC-03` | **Desain Auth UI & Penghapusan Modul FAQ** | `Confirmed` | Seluruh halaman auth memakai satu keluarga desain **Centered Card Minimalis-Modern Dual-Theme** seragam (CSS/JS Vite); *Login Notice Banner* opsional dari Settings dipertahankan; modul **FAQ bawaan (`Faq`, `faqs`, `FaqManagement`, `FaqAccordion`) dihapus total**. |
| `DEC-04` | **Kebijakan Dukungan Database (RDBMS)** | `Confirmed` | **PostgreSQL sebagai Primary Production DB** (partisi bulanan audit, indeks `GIN`, & tab penuh DB Monitor aktif kondisional di PG), namun seluruh migrasi & query inti **wajib kompatibel dengan MySQL 8+ / MariaDB & SQLite**. |
| `DEC-05` | **Kontrol Modul Ekstensi 2-Lapis** | `Confirmed` | `config/platform.php` mengontrol modul ekstensi mana yang dimuat (melewati migrasi `database/migrations/extensions/<module>/`, rute, & menu bila dinonaktifkan proyek turunan) + UI *Feature Flags* untuk sakelar runtime pada modul yang aktif. |
| `DEC-06` | **Pemisahan Dynamic Forms dari `ServiceCatalog`** | `Confirmed` | `Dynamic Forms` berdiri mandiri di `/system/forms` (kelola Form, Versi, Builder, Workflow & Submissions langsung); `ServiceCatalog` dipisah sebagai ekstensi opsional bersih tanpa kolom tarif `price_umum`/`price_komersil` SELARAS. |
| `DEC-07` | **Hybrid Storage Jawaban Dynamic Form** | `Confirmed` | Simpan objek jawaban lengkap di `form_submissions.answers` (`JSON`, mendukung repeater bersarang) + proyeksikan otomatis field *searchable/reportable* ke tabel terindeks `form_submission_values` agar filter, cek unik, & grafik cepat di PG, MySQL, & SQLite. |
| `DEC-08` | **Satu Ledger Audit Terpadu + Dua Antarmuka UI** | `Confirmed` | Konsolidasikan 9 tabel log terpisah menjadi **1 tabel `system_audit_logs`** ber-stream kategori & partisi bulanan (satu pipa redaksi PII & HMAC, tanpa `TRUNCATE`), disajikan melalui `Audit Explorer` (Admin) dan `Log Aktivitas Saya` (semua user). |
| `DEC-09` | **Standar Tunggal Driver WhatsApp (`WAKU`)** | `Confirmed` | Pertahankan `xdiego1st/wa-integration` (**WAKU**) sebagai satu-satunya driver WhatsApp standar di seluruh proyek `XProject`, dengan *graceful auto-skip* otomatis jika API key kosong pada instalasi baru. |
| `DEC-10` | **Provider Resmi Cloud Storage Center** | `Confirmed` | Dukung resmi 3 provider berbasis Flysystem: `Local` (Public & Private disk), `S3-Compatible` (AWS S3, MinIO, Cloudflare R2 via `flysystem-aws-s3-v3`), dan `Google Drive` (perbaikan auto-refresh token OAuth & CSRF `state`). |
| `DEC-11` | **Kebijakan Eksekusi Restore Backup** | `Confirmed` | UI `Backup Center` khusus untuk Buat Backup, Upload Cloud, Verifikasi Checksum `SHA-256`, & Download Arsip; eksekusi *Restore* dibatasi khusus melalui CLI (`php artisan platform:backup-restore`) demi keamanan produksi. |
| `DEC-12` | **Penghapusan Total Fitur SSO dari Core** | `Confirmed` | Hapus total `sso-auth-pku` dan **tidak perlu** menyertakan konektor SSO generik di `XProject` agar autentikasi inti tetap ramping (aplikasi turunan yang butuh SSO memasang sendiri). |
| `DEC-13` | **Penghapusan Total Fitur AI dari `XProject`** | `Confirmed` | Keluarkan 100% fitur AI (`ai_providers`, `ai_models`, AI Assistant) dari `XProject`. |
| `DEC-14` | **Kurasi 5 Ekstensi Utilitas Bawaan** | `Confirmed` | Pertahankan kelima-limanya (`Visitor Traffic` secara asinkron opsional non-Livewire, `Penomoran Surat`, `TTD Digital` raster privat, `API Access Keys`, dan `Short URL`) sebagai ekstensi konfigurabel di `config/platform.php`. |
| `DEC-15` | **Modernisasi Native Bootstrap Laravel 13 & Paket** | `Confirmed` | Modernisasi penuh `bootstrap/app.php` ke standar native Laravel 13 (`Application::configure()` + `routes/console.php`, hapus legacy `Http\Kernel` & `Console\Kernel`), hapus paket duplikat/mati (`mckenziearts/laravel-notify`, `motion`, `mcp-postgres-server`), dan pindahkan `tinker` & `telescope` ke `require-dev` / kondisional. |
| `DEC-16` | **CLI Initializer Proyek Baru di `XProject`** | `Confirmed` | Sediakan perintah CLI bawaan (`php artisan platform:init` & `./scripts/create-project.sh`) langsung di `XProject` untuk menginisialisasi identitas aplikasi baru, memilih modul ekstensi aktif di `config/platform.php`, dan setup `.env` satu langkah. |

---

## 3. Pernyataan Validasi Akhir Fase PRD

- **Kebenaran Sumber**: Seluruh analisis, temuan bug, dan rancangan dalam ke-16 dokumen PRD ini didasarkan 100% pada kode sumber aktual `ProjectStarter` (`XProject` + `ProjectStarter`) dan `SIDAK`.
- **Integritas Kode Sumber**: **Nol (0)** berkas kode aplikasi, konfigurasi, rute, aset, maupun migrasi pada `ProjectStarter` dan `XProject` yang diubah selama penyusunan PRD ini.
- **Keselamatan Produksi `SIDAK`**: **Nol (0)** berkas, konfigurasi, Git history, maupun basis data pada `SIDAK` yang disentuh atau dimodifikasi.
