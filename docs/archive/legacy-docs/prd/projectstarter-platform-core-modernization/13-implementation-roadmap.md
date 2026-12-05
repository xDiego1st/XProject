# 13 — Implementation Roadmap (`Phase 0` – `Phase 8`)

**Status:** `Target State` Dependency-Ordered Execution Plan

---

## 1. Evaluasi Ulang Urutan Fase Berdasarkan Temuan Audit Teknis

Urutan fase awal dievaluasi ulang terhadap dependensi aktual kode sumber dengan **dua penyesuaian teknis penting**:

1. **Penyatuan Standar UI Dasar & Migrasi Bersih ke `Phase 1`**: Komponen tabel modular, *Progressive Shimmer*, dan migrasi baseline bersih harus disiapkan di `Phase 1` bersamaan dengan pembersihan *Public Website* agar seluruh modul yang dibangun pada `Phase 2–7` tidak perlu direfaktor ulang tampilan maupun migrasinya.
2. **Pemindahan *Security & Unified Audit Ledger* Maju ke `Phase 3` (Sebelum *System Infrastructure* `Phase 4`)**:
   Hasil audit membuktikan bahwa `UnifiedAuditLogger` (`system_audit_logs`), `CorrelationContextMiddleware`, dan re-autentikasi *sudo mode* (`IamSecuritySetting`) merupakan **dependensi prasyarat** bagi tindakan administratif berisiko tinggi di *System Center* (*Maintenance Mode*, *DB Vacuum/Kill*, *Backup/Cloud Connection*, *Scheduler Run*). Membangun *Audit & Security* di `Phase 3` mencegah penulisan dua kali ke tabel audit lama yang akan dihapus.

```mermaid
flowchart LR
    P0["Phase 0<br/>Audit & Baseline PRD<br/>(SELESAI)"] --> P1["Phase 1<br/>Public Cleanup, Legacy Purge,<br/>Clean DB & UI Shell"]
    P1 --> P2["Phase 2<br/>Hardened Auth, Neutral Users<br/>& Single-Engine IAM"]
    P2 --> P3["Phase 3<br/>Unified Audit Ledger,<br/>Security Center & Crypto"]
    P3 --> P4["Phase 4<br/>System Center, Scheduler Task V1,<br/>DB Monitor & Spatie Backup"]
    P4 --> P5["Phase 5<br/>Cloud Storage Multi-Driver<br/>& Notification Orchestrator"]
    P5 --> P6["Phase 6<br/>Dynamic Form Engine v2<br/>& Configurable Workflow"]
    P6 --> P7["Phase 7<br/>Import/Export Streaming<br/>& Configurable Utilities"]
    P7 --> P8["Phase 8<br/>Fresh-Install QA, Pen-Test,<br/>Provisioning CLI v2 & Release"]
```

---

## 2. Rincian Eksekusi Setiap Fase

### Phase 0 — Repository Audit, Reverse Engineering & Architecture Baseline *(Completed in This Document Suite)*
- **Objective**: Menginventarisasi kondisi nyata `ProjectStarter` dan `SIDAK` secara *read-only*, memetakan celah `P0/P1` dan jebakan aset bersama, serta membekukan spesifikasi PRD.
- **Deliverables**: Seluruh 16 dokumen PRD (`README.md` + `01` s/d `15`) di `docs/prd/projectstarter-platform-core-modernization/`.
- **Definition of Done**: Seluruh 42 fitur terklasifikasi, 120 requirement terpetakan di *Traceability Matrix*, dan 0 perubahan kode sumber pada kedua repositori.

---

### Phase 1 — ProjectStarter Foundation Cleanup, Clean DB Baseline & Core UI Kit
- **Objective**: Menghapus total *Public Website/CMS* dan residu domain lama tanpa memutus aset bersama, menata ulang migrasi bersih lintas-DB, serta mengadopsi komponen UI/Tabel/Shimmer standar.
- **Scope & Technical Tasks**:
  1. Relokasi `maplibre-gl.css`, `maplibre-gl.js`, `map-picker-v2.js` ke `public/assets/vendor/maplibre/`; ganti `public-select2` di `dinamis-field.blade.php` dengan `<x-custom.forms.select2>`; pertahankan Quill.
  2. Hapus rute/Livewire/Blade/model/migrasi/seeder `Public\*`, `System\Public\*`, & `Faq*`, hapus `RestrictDashboardForUserRole` (jadikan `/dashboard` shell adaptif tunggal untuk semua role), modernisasi `bootstrap/app.php` ke standar native Laravel 13 (`Application::configure()`), hapus `custom-style-public.css`, JS artikel/mitra, `armada-tracker.js`, `public/front-assets/*`, paket duplikat/mati (`mckenziearts/laravel-notify`, `motion`, `mcp-postgres-server`), pindahkan `tinker`/`telescope` ke `require-dev`, serta hapus artefak sampah root (`composer.phar`, `*_temp`, `build_old`).
  3. Hapus seluruh residu SELARAS/LLTT/PDAM/SIMBG/Pekanbaru (`PdamGeojsonController`, `LegacyCustomerImport`, `PetugasImport`, `DokumenSeeder`, `SurveyAnswerSeeder`, `OAuthSSOPKUController`, migrasi `lltt_*`, rumus tangki septik).
  4. Konsolidasikan migrasi bebas duplikasi & kompatibel SQLite/PostgreSQL/MySQL; aktifkan kembali pengujian SQLite cepat + PostgreSQL.
  5. Adopsi komponen `<x-custom.table.*>`, `<x-custom.shimmer.*>`, `WithCustomPagination`, `WithBulkAction` (Gmail Exclusion), `WithTableFilter` (PHP 8.5), `WithProgressiveDeferredLoad`, dan ganti `selaras_theme` menjadi `app_theme` (5 Quad-Ancestor Dark Mode).
- **Dependencies**: `Phase 0`.
- **Deliverables**: Repositori starter bersih bebas portal publik/legacy, suite komponen UI Admin lengkap, dan tes batas kontaminasi aktif.
- **Risks**: Terhapusnya aset MapLibre/Quill atau putusnya redirect `public.home` (dimitigasi urutan tugas #1 sebelum #2).
- **Testing & Acceptance Criteria (`TEST-001`, `TEST-002`, `TEST-003`)**: `migrate:fresh --seed` sukses di SQLite & PostgreSQL; `npm run build` sukses; 0 kata kunci domain lama; `/login` dan `/dashboard` HTTP 200.
- **Definition of Done**: Seluruh kriteria `FR-CLN-001`..`005` dan `UI-001`..`010` lulus otomatis.

---

### Phase 2 — Hardened Authentication, Neutral User Management & Unified IAM Center
- **Objective**: Membangun fondasi autentikasi netral yang aman dan menyatukan mesin IAM tunggal bebas konflik skala role.
- **Scope & Technical Tasks**:
  1. Rancang ulang `resources/views/auth/*` minimalis, modular Vite, Dual-Theme; perbaiki `LoginResponse`, `LogoutResponse`, dan tabrakan rute `routes/jetstream.php`.
  2. Implementasikan `AuthenticateAttemptGuard` (`status_account == 1` + `locked_until`), toggle konfigurasi registrasi & verifikasi email, invalidasi sesi/token saat reset sandi, throttling `last_seen` 5 menit, dan jadwal `sanctum:prune-expired`.
  3. Adopsi `OtpChallengeService` (`password_reset_otps`) lintas kanal bebas *enumeration oracle*.
  4. Bersihkan skema `users` (tanpa NIK/Wilayah/OPD), buat `SecureProfilePhoto` *fail-closed* (scan penuh), dan amankan *bulk reset password*.
  5. Konsolidasikan `UnifiedAuthorizationService` (skala role `0–100`: `SUPER-ADMIN=100, ADMIN=80, MANAGER=50, USER=10`), hapus `user_role_permission_overrides`, terapkan versioned cache (tanpa `Cache::tags`), adopsi `iam_role_menu_permissions` + `menu.access` konsisten di seluruh rute admin, dan hubungkan `FeatureFlagService`.
- **Dependencies**: `Phase 1`.
- **Deliverables**: Modul `App\Platform\Auth` & `App\Platform\Iam` lengkap beserta seeder role/izin netral.
- **Risks**: Regresi akses halaman sistem akibat transisi skala role `1..5` ke `0..100`.
- **Testing & Acceptance Criteria (`TEST-004`, `TEST-005`)**: Akun `status_account=0` ditolak di Web & API; evaluasi Gate runtime == `IamSimulator` di semua driver cache.
- **Definition of Done**: Seluruh `FR-AUT-001`..`006` dan `FR-IAM-001`..`008` lulus pengujian.

---

### Phase 3 — Unified Audit Ledger, Security Center & Field Encryption
- **Objective**: Menyediakan buku besar audit terpadu yang imutabel dan menegakkan kebijakan keamanan runtime sebelum modul infrastruktur operasional dibangun.
- **Scope & Technical Tasks**:
  1. Bangun `CorrelationContextMiddleware`, `AuditPiiRedactor`, `UnifiedAuditLogger` (`RecordAuditEventJob`), tabel `system_audit_logs` (partisi bulanan PG + rantai HMAC per partisi), hapus 7 tabel audit terfragmentasi & hapus fitur `TRUNCATE` UI.
  2. Bangun `UnifiedAuditExplorer` (`/system/audit`), `/account/my-activity`, dan jadwal arsip terenkripsi `audit:archive`.
  3. Hubungkan 18 kebijakan `IamSecuritySetting` ke runtime (sandi, lockout akun+IP, sesi, 2FA), perbaiki invalidasi cache `FirewallService::blockIp()`, amankan `ModalSecurityOtp` & manajemen sesi anti-IDOR, dan terapkan CSP berbasis `@nonce`.
  4. Ekstrak `EncryptedFieldService` (`AES-256-GCM` + `HMAC-SHA-256` blind index) domain-agnostik.
- **Dependencies**: `Phase 2`.
- **Deliverables**: `App\Platform\Audit` & `App\Platform\Security` aktif penuh.
- **Testing & Acceptance Criteria (`TEST-006`, `TEST-007`)**: 0 kebocoran password/token di audit log; percobaan `forceLogout` terhadap `SUPER-ADMIN` oleh staf ditolak HTTP 403; manipulasi DB terdeteksi verifikator HMAC.
- **Definition of Done**: Seluruh `FR-ACT-001`..`006` dan `FR-SEC-001`..`007` lulus pengujian.

---

### Phase 4 — System Center, Scheduler Task V.1.0, DB Monitor & Spatie Backup
- **Objective**: Menghadirkan observabilitas infrastruktur riil, orkestrasi tugas latar belakang, konsol diagnostik DB, dan pencadangan terenkripsi yang valid.
- **Scope & Technical Tasks**:
  1. Adopsi `TrackedJob`, `JobProgress` (`Cache::lock`), `AbortIfTaskCancelled`, `SchedulerTaskRecoveryService`, `GlobalSchedulerTaskDock`, dan `QueueMonitor` berbasis Redis `SCAN` (tanpa coupling OPD).
  2. Perbaiki `SystemHealthService` (metrik riil lintas DB/OS), amankan `MaintenanceService` (konfirmasi sandi + tampilkan URL bypass), buat penampil log tail-streamed aman, dan perbaiki redaksi `TelescopeServiceProvider`.
  3. Tutup celah RCE di `SchedulerMonitor` dengan allowlist event jadwal terdaftar, pindahkan `laravel/tinker` ke `require-dev`, dan tambahkan retensi `scheduled_task_logs`.
  4. Adopsi `DatabaseMonitor` di balik `DatabaseInspectorDriverInterface` (tanpa `Cache::flush()`).
  5. Integrasikan `BackupCenter` dengan `spatie/laravel-backup` (enkripsi AES-256 + verifikasi checksum SHA-256), adopsi `WebSettings` bulk cache (hardened logo raster & notice sanitizer), dan `SmartNavigationService` ber-otorisasi.
- **Dependencies**: `Phase 3`.
- **Deliverables**: `App\Platform\TaskQueue`, `App\Platform\System`, dan `App\Platform\Settings`.
- **Testing & Acceptance Criteria (`TEST-006`, `TEST-008`)**: Perintah Artisan liar di `SchedulerMonitor` ditolak; arsip backup terenkripsi terbentuk valid; 0 pemanggilan Redis `KEYS`.
- **Definition of Done**: Seluruh `FR-SYS-001`..`009` dan `FR-EXT-001` lulus pengujian.

---

### Phase 5 — Cloud Storage Center, Private Media Vault & Notification Engine
- **Objective**: Menyelesaikan abstraksi penyimpanan berkas multi-provider dan mesin komunikasi multi-kanal waktu nyata.
- **Scope & Technical Tasks**:
  1. Pasang adapter Flysystem `Local`, `S3/MinIO/R2`, dan `GoogleDriveProvider` yang diperbaiki (`token_expires_at` refresh otomatis, validasi `state` CSRF, streaming download, tanpa bocor `client_secret`).
  2. Implementasikan `RegisteredFileManifestRegistry`, pemindaian yatim asinkron, disk privat default, `MediaPolicy` *fail-closed*, dan *temporary signed URL* (`attachment` untuk non-raster).
  3. Adopsi `NotificationOrchestrator` (`InApp`, `Mail`, `WhatsApp`, `Reverb`), satukan `notification_templates`, perbaiki `config/broadcasting.php` (`reverb`), tambah `user_notification_preferences`, dan ekstrak ekstensi `Campaigns`.
- **Dependencies**: `Phase 4`.
- **Deliverables**: `App\Platform\Storage`, `App\Platform\Notification`, dan `App\Extensions\Campaigns`.
- **Testing & Acceptance Criteria (`TEST-009`, `TEST-011`)**: Refresh OAuth berjalan otomatis; tanda tangan & logo tidak masuk daftar file yatim; notifikasi terdeduplikasi dan menghormati preferensi user.
- **Definition of Done**: Seluruh `FR-STO-001`..`007` dan `FR-NOT-001`..`006` lulus pengujian.

---

### Phase 6 — Dynamic Form Engine v2 & Configurable Workflow Engine
- **Objective**: Membangun mesin formulir dinamis ber-versi dan alur kerja persetujuan generik yang bebas kehilangan skema dan bebas logika bisnis SIDAK/LLTT.
- **Scope & Technical Tasks**:
  1. Implementasikan pengelolaan Form mandiri di `/system/forms` (terpisah dari `ServiceCatalog`), tabel `form_versions` immutable, serta **Hybrid Submission Storage** (`form_submissions.answers` JSON + proyeksi terindeks `form_submission_values`).
  2. Rombak `ServiceSchemaBuilder` menjadi *non-destructive* berbasis UUID field stabil, lengkapi UI Builder untuk 18+ tipe field, konfigurator validasi, dan editor *Conditional Logic* (`AND`/`OR`, `depends_on`).
  3. Implementasikan draft berbasis basis data, `FormSubmissionPolicy`, penandaan field sensitif, dan agregasi laporan kompatibel PostgreSQL.
  4. Generalisasi `WorkflowService` polimorfik (`workflow_definitions`, `workflow_statuses`, `workflow_transitions`, `workflow_states`, `workflow_histories`) yang terhubung ke event notifikasi & audit, serta rapikan ekstensi `ServiceCatalog`.
- **Dependencies**: `Phase 5`.
- **Deliverables**: `App\Extensions\DynamicForms`, `App\Extensions\Workflow`, dan `App\Extensions\ServiceCatalog`.
- **Testing & Acceptance Criteria (`TEST-010`)**: Edit ulang form di Builder menyimpan 100% rules/conditions; submission v1 tetap utuh setelah publikasi v2; workflow multi-peran berjalan tanpa referensi Kelurahan/Kecamatan.
- **Definition of Done**: Seluruh `FR-FRM-001`..`009` lulus pengujian.

---

### Phase 7 — Configurable Platform Extensions (Import/Export, Org Scope & Curated Utilities)
- **Objective**: Melengkapi paket ekstensi produktivitas enterprise dengan kontrol aktivasi 2-lapis (`config/platform.php` + *Feature Flags*).
- **Scope & Technical Tasks**:
  1. Terapkan pemuat migrasi/rute/menu kondisional per ekstensi berdasarkan `config/platform.php`.
  2. Adopsi `GenericImportEngine` + `UniversalImportWizard` (`#[Locked] $importJobId` + cek Policy, SQL portabel, `LookupReconciliationInterface` menggantikan wilayah Pekanbaru, `UserImportAdapter` bersih).
  3. Adopsi `StreamingXlsxWriter` + `FormulaInjectionSanitizer` dengan penyimpanan hasil ekspor wajib di disk privat.
  4. Perkeras `LetterFormat`/`LetterNumberService`, `SignatureSetting` (`#[Locked] $isSuperAdmin`, raster-only di disk privat), `AccessKeyList` (kepemilikan & scoped abilities), `OrganizationScope` (`scope_type` *fail-closed*), `VisitorAnalytics` (asinkron non-Livewire), dan `ShortUrlService`.
- **Dependencies**: `Phase 4`, `Phase 5`.
- **Deliverables**: Seluruh modul di `App\Extensions\*` siap dikonfigurasi via `config/platform.php`.
- **Testing & Acceptance Criteria (`TEST-006`, `TEST-011`)**: Eksploitasi lintas `ImportJob`, SVG signature, dan pencabutan API key orang lain ditolak 100%; ekspor 50k baris lulus uji batas memori.
- **Definition of Done**: Seluruh `FR-EXT-002`..`004` lulus pengujian.

---

### Phase 8 — Stabilization, Security & Performance Verification, Provisioning CLI v2 & Release
- **Objective**: Memvalidasi keseluruhan platform secara menyeluruh pada instalasi bersih, memfinalisasi `create-project.sh` v2, dan menerbitkan rilis `ProjectStarter v2.0`.
- **Scope & Technical Tasks**:
  1. Perbarui `scripts/create-project.sh` & `scripts/lib/identity_replacer.py` untuk mendukung struktur `ProjectStarter v2.0` (termasuk opsi pemilihan ekstensi aktif awal) dan jalankan uji provisioning end-to-end.
  2. Jalankan suite lengkap `TEST-001` s/d `TEST-012`, audit kontras Dual-Theme, benchmark anggaran query *App-Shell*, benchmark memori streaming, dan pemeriksaan `vendor/bin/pint --test`.
  3. Perbarui dokumentasi resmi pengembang (`README.md`, panduan arsitektur modul, panduan pembuatan aplikasi turunan).
- **Dependencies**: `Phase 1` s/d `Phase 7`.
- **Deliverables**: Rilis stabil `ProjectStarter v2.0.0` siap pakai untuk proyek-proyek baru.
- **Definition of Done**: 100% kriteria pada `15-acceptance-criteria.md` terpenuhi dengan 0 perubahan pada `SIDAK`.
