# 03 — Feature Inventory (ProjectStarter & SIDAK)

**Status:** Verified `Current State` Inventory  
**Cakupan:** Inventarisasi komprehensif **42 fitur & sub-sistem** yang ditemukan di kode sumber `ProjectStarter` dan `SIDAK`, dievaluasi berdasarkan 19 atribut audit teknis (tujuan, masalah yang diselesaikan, lokasi kode, rute, model, tabel, migrasi, service, Livewire/controller, job/event/scheduler, izin, UI/UX, integrasi, ketergantungan SIDAK, kelemahan aktual, potensi generik, dan kebutuhan refactoring).

---

## Ringkasan Statistik Inventarisasi

| Kelompok Domain | Jumlah Fitur | Tersedia di `ProjectStarter` | Tersedia / Diperluas di `SIDAK` |
|---|:---:|:---:|:---:|
| **1. Authentication, User, IAM & Access Control** | 7 | 6 (v1 / parsial) | 7 (ditambah OTP WA, Menu Matrix, PII User) |
| **2. System Center, Queue, DB, Backup & Config** | 8 | 7 (v1 / sebagian stub) | 8 (Scheduler Task V.1.0, DB Monitor 8-Tab, Smart Nav) |
| **3. Security Center, Firewall, Crypto & Audit Trail** | 4 | 3 (terfragmentasi) | 4 (ditambah User Activity Log & PII Crypto) |
| **4. Cloud Storage, Media, Notification & Extensions** | 9 | 7 (v1) | 8 (Orchestrator, Campaign, Generic Import, Streaming Export) |
| **5. Public Website, Legacy & Domain Spesifik SIDAK** | 14 | 3 (Public CMS, LLTT, SSO PKU) | 13 (Population Hub, GIS MVT, Survey, OPD, AI/Executive, APK) |
| **Total Fitur Ditemukan** | **42** | **26** | **40** *(LetterFormat dihapus di SIDAK; Public Web di-redirect)* |

---

## 1. Domain Authentication, User Management & IAM (`FEAT-001` s/d `FEAT-005`, `FEAT-024`, `FEAT-028`)

### `FEAT-001` — Multi-Guard Authentication & Session Foundation
- **Tujuan & Masalah yang Diselesaikan**: Menyediakan autentikasi web berbasis sesi dan token API dengan proteksi 2FA/TOTP, *rate-limiting*, reset kata sandi email, dan manajemen sesi peramban.
- **Lokasi Implementasi & Rute**: `app/Actions/Fortify/*`, `app/Providers/{FortifyServiceProvider,JetstreamServiceProvider}.php`, `app/Http/Controllers/Api/AuthController.php`, `app/Http/Responses/{LoginResponse,LogoutResponse}.php`, `resources/views/auth/*`, `routes/{web,api,jetstream}.php`.
- **Model, Tabel & Migrasi**: `User` (`users`), `Session` (`sessions`), `password_reset_tokens`, `personal_access_tokens` (`01_core/*`).
- **Permission, Integrasi & UI/UX**: Terhubung dengan `IamLoginHistory`, `SecurityEvent`, dan `UserActivity`; memakai `<x-guest-layout>` (`layouts/guest.blade.php`).
- **Ketergantungan Bisnis & Kelemahan Aktual**:
  1. Login web **tidak memeriksa `status_account == 0`** (`JetstreamServiceProvider.php`).
  2. `Features::registration()` dan `emailVerification()` dikomentari statis di `config/fortify.php` (belum konfigurabel via `.env`/pengaturan).
  3. `auth/login.blade.php` di Starter berukuran 3.125 baris dengan CSS/JS inline bertema IPAL serta tautan ke `public.home`, `public.faq.index`, dan `auth.sso.redirect`; di SIDAK bertuliskan `SIDAK • PEMKO PEKANBARU`.
  4. Reset sandi belum membatalkan sesi aktif lain & token Sanctum; middleware `CleanExpiredTokens` melakukan `DELETE` pada setiap request API.
- **Potensi Generik & Perubahan Target**: **Sangat Tinggi (Core)**. Pisahkan UI login menjadi netral & modular, aktifkan toggle registrasi/verifikasi email via konfigurasi, wajibkan cek `status_account` & `locked_until` di semua *guard*, serta cabut sesi lain saat sandi direset.

### `FEAT-002` — OTP Password Recovery (`password_reset_otps`)
- **Tujuan & Masalah yang Diselesaikan**: Pemulihan kata sandi menggunakan kode OTP 6 digit berbatas waktu ketika pengguna tidak memiliki akses email aktif.
- **Lokasi Implementasi & Rute (`SIDAK` only)**: `app/Services/Auth/PasswordResetOtpService.php`, `app/Http/Controllers/Auth/WhatsAppPasswordResetController.php`, `routes/web.php` (`/forgot-password/whatsapp/*`), `config/auth_otp.php`.
- **Model, Tabel & Migrasi**: `PasswordResetOtp` (`password_reset_otps` — `2026_11_22_110000_create_password_reset_otps_table.php`).
- **Kelemahan & Ketergantungan SIDAK**: Endpoint `lookup` membocorkan apakah akun/nomor telepon terdaftar (*user enumeration oracle*); terikat keras pada facade `WhatsApp::send()` dan format nomor `+62`; belum memiliki *scheduled pruning*.
- **Potensi Generik & Perubahan Target**: **Tinggi (Core)**. Abstraksikan menjadi `OtpChallengeService` lintas kanal (`EmailOtpChannel` default + `MessagingOtpChannel` opsional), hilangkan *enumeration oracle* dengan respons seragam, dan jadwalkan pembersihan baris kedaluwarsa.

### `FEAT-003` — User Lifecycle & Profile Management
- **Tujuan & Masalah yang Diselesaikan**: Pengelolaan akun pengguna (CRUD, *soft delete/restore*, *bulk actions*, ekspor/impor, foto profil aman, profil mandiri).
- **Lokasi Implementasi & Rute**: `app/Livewire/Data/TableUserList.php`, `app/Livewire/Page/System/User/PageUserDetail.php`, `app/Livewire/Page/Login/ProfileSettings.php`, `app/Livewire/Login/PageSetProfile.php`, `app/Rules/SecureProfilePhoto.php`, `app/Policies/UserPolicy.php`; rute `/data/user/{role}/list`, `/system/users/detail/{id}`, `/user/profile`.
- **Model & Tabel**: `User` (`users`).
- **Ketergantungan SIDAK/SELARAS & Kelemahan Aktual**:
  1. Tabel `users` tercemar kolom kependudukan/wilayah/OPD (`nik`, `rt`, `rw`, `kelurahan`, `kecamatan`, `no_wa`, ditambah `nip`, `pd_asal`, `nik_encrypted`, `kecamatan_id`, `kelurahan_id` di SIDAK).
  2. `User::$guarded = []` tidak aman; `Prunable` menghapus permanen user soft-deleted setelah 30 hari (merusak FK histori audit); `User::updateProfilePhoto()` *fail-open* menyimpan file mentah jika dekode GD gagal; `User::onBulkAction('reset_password')` menyetel sandi statis `'password'`.
- **Potensi Generik & Perubahan Target**: **Sangat Tinggi (Core)**. Rampingkan tabel `users` ke atribut identitas universal (`name`, `username`, `email`, `phone_e164`, `status_account`, `locked_until`, `must_change_password`), pindahkan atribut spesifik ke tabel profil modul bisnis, dan buat `SecureProfilePhoto` *fail-closed*.

### `FEAT-004` — Role, Permission & IAM Center
- **Tujuan & Masalah yang Diselesaikan**: Pengelolaan RBAC hierarkis, matriks izin visual (*Live Access Matrix*), *user permission overrides*, *role menu permissions*, dan *Access Simulator* dengan jejak evaluasi (*trace*).
- **Lokasi Implementasi & Rute**: `app/Livewire/System/Iam/*` (14 komponen), `app/Services/Iam/{AuthorizationService,EffectivePermissionService,IamSimulatorService,IamAuditLogger}.php`, `app/Http/Middleware/{IamAccessMiddleware,EnforceMenuRouteAccess}.php`; rute `/system/iam/*`.
- **Model & Tabel**: `Role`, `Permission`, `IamRoleMetadata`, `IamPermissionGroup`, `IamPermissionGroupItem`, `IamUserOverride`, `UserRolePermissionOverride`, `IamRoleMenuPermission` (SIDAK), `IamAccessRequest`, `IamRoutePermission`, `IamAuditLog` (`02_iam/*`).
- **Kelemahan & Ketergantungan Aktual**:
  1. **Split-Brain Engine**: `User::checkPermissionTo()` memanggil `AuthorizationService` (`user_role_permission_overrides` hanya DENY), sedangkan `EffectivePermissionService` (`iam_user_overrides` ALLOW/DENY + expiry + feature flags) **sama sekali tidak pernah dipanggil** saat *runtime*!
  2. **Konflik Skala Level Role**: Skala `1..5` vs `1..8` menyebabkan `ADMIN-KELURAHAN (4)` lolos otorisasi `level >= 4` di SIDAK, dan komponen ber-syarat `< 8` mengunci `ADMINISTRATOR (4)` di Starter.
  3. `IamAccessMiddleware` mengabaikan `$permission`; `/system/*` di SIDAK lupa memasang middleware `menu.access`.
- **Potensi Generik & Perubahan Target**: **Sangat Tinggi (Core)**. Satukan ke satu `UnifiedAuthorizationService` dengan skala level `0–100` (`SUPER-ADMIN=100, ADMIN=80, MANAGER=50, USER=10`), hapus tabel duplikat `user_role_permission_overrides`, ganti `Cache::tags` dengan *versioned cache keys*, dan wajibkan role awal netral.

### `FEAT-005` — Runtime Feature Flags (`iam_feature_flags`)
- **Tujuan & Masalah yang Diselesaikan**: Sakelar aktivasi modul/fitur secara dinamis termasuk *percentage rollout* dan penargetan spesifik role/user.
- **Lokasi Implementasi & Rute**: `app/Livewire/System/Iam/{IamFeatureFlagList,IamFeatureFlagDetail}.php`, `app/Models/Iam/{IamFeatureFlag,IamFeatureFlagTarget}.php`; rute `/system/iam/feature-flags`.
- **Kelemahan Aktual**: Belum dievaluasi oleh `User::checkPermissionTo()` maupun *Module Registry* sidebar/route; memanggil `Cache::tags(['iam'])` yang memicu `BadMethodCallException` pada driver cache `database`/`file`.
- **Potensi Generik & Perubahan Target**: **Sangat Tinggi (Core)**. Hubungkan ke `FeatureFlagService` bebas `Cache::tags` dan integrasikan dengan pendaftaran modul platform, rute (`feature:<key>` middleware), serta visibilitas menu sidebar.

### `FEAT-024` — Organizational / Data Scope Control (`iam_user_scopes`)
- **Tujuan & Masalah yang Diselesaikan**: Pembatasan cakupan baris data (*row-level scoping*) berdasarkan unit kerja/cabang/wilayah.
- **Lokasi Implementasi**: `app/Livewire/System/Iam/IamUserScopeManager.php`, `app/Models/Iam/IamUserScope.php`, `app/Traits/HasDataScope.php`, `app/Support/ScopeUser.php`.
- **Kelemahan & Ketergantungan Aktual**: `IamUserScopeManager` gagal SQL karena query kolom `scope_key` (nama kolom aktual: `scope_type`); `ScopeUser` terikat keras pada `kecamatan`/`kelurahan` Pekanbaru; `HasDataScope` bersifat *fail-open* jika user belum memiliki baris scope.
- **Potensi Generik & Perubahan Target**: **Sedang–Tinggi (Configurable Extension)**. Jadikan modul opsional `OrganizationScope` yang generik (`organization_units` pohon hierarkis + `iam_user_scopes` *fail-closed*), tidak mengasumsikan struktur Kecamatan/Kelurahan/OPD.

### `FEAT-028` — Async Visitor Analytics & Short URL Extensions
- **Lokasi Implementasi**: `VisitorDeviceCenter.php` (`shetabit_visits`), `ShortUrlService.php` (`short_urls`).
- **Evaluasi & Perubahan Target**: **Configurable Extensions** di `config/platform.php`. Jadikan `VisitorAnalytics` asinkron & opsional (mengecualikan request `/livewire/*` dan `/api/*` agar 0 overhead pada back-office) untuk proyek turunan yang menambahkan halaman publik, serta pertahankan pemendek URL `ShortUrlService`. *(Catatan Keputusan Desain: Fitur SSO dan modul FAQ dihapus total dari platform inti).*

---

## 2. Domain System Center, Observability, Queue, Backup & Config (`FEAT-006` s/d `FEAT-010`, `FEAT-015` s/d `FEAT-017`)

### `FEAT-006` — System Overview, Health Probes & Maintenance Management
- **Lokasi Implementasi & Rute**: `SystemManagementCenter.php`, `SystemHealthService.php`, `MaintenanceService.php`, `HealthCheckController.php`; rute `/system/overview`, `/up`, `/up/ready`.
- **Kelemahan Aktual**: `SystemHealthService` menghasilkan angka RAM palsu `rand(40, 75)`, hari SSL statis `'89'`, dan backup palsu `subHours(2)`; query `pg_stat_activity` dan `Redis::llen` mengunci driver PG/Redis; `MaintenanceService::readLogFile()` rawan *path traversal* & OOM; aksi `SystemManagementCenter` tidak memvalidasi ulang otorisasi/sandi di sisi server.
- **Perubahan Target**: **Core**. Gunakan probe metrik riil lintas OS/DB/Queue, streaming log berbasis `basename()` + `fseek()`, serta konfirmasi sandi server-side sebelum *Maintenance Mode* / *Cache Clear*.

### `FEAT-007` — Scheduler Task V.1.0 & Dynamic Queue Monitor
- **Lokasi Implementasi & Rute**: `TrackedJob.php`, `JobProgress.php`, `WithJobProgress.php`, `GlobalSchedulerTaskDock.php` (SIDAK), `AbortIfTaskCancelled.php` (SIDAK), `SchedulerTaskRecoveryService.php` (SIDAK), `QueueRegistryService.php` (SIDAK), `QueueMonitor.php`, `BulkQueueMonitorActionJob.php` (SIDAK), `SchedulerTaskDownloadController.php` (SIDAK); rute `/system/queue-monitor`, `/internal/scheduler-tasks/{token}/download`.
- **Kelemahan & Ketergantungan SIDAK**: Di Starter belum ada *Global Dock*, rekonsiliasi PID mati, dan `QueueMonitor` lupa cek `$this->authorize('manage')`. Di SIDAK, fitur ini sangat matang namun tercemar impor `OpdScopeResolverService` & `OpdSyncRun`, memakai perintah Redis pemblokir `$redis->keys(...)` pada mode non-cluster, dan *race condition* array cache pada `JobProgress`.
- **Perubahan Target**: **Core**. Adopsi penuh arsitektur SIDAK ke Core setelah melepas dependensi OPD (diganti event generik `SchedulerTaskInterrupted`), mengganti `KEYS` dengan `SCAN`, dan mengamankan indeks token dengan `Cache::lock()`.

### `FEAT-008` — Scheduler Monitor (`scheduled_task_logs`)
- **Lokasi Implementasi & Rute**: `SchedulerMonitor.php`, `SchedulerMonitorService.php`, `ScheduledTaskLog.php`; rute `/system/scheduler-monitor`.
- **Kelemahan Aktual**: **Celah RCE `Artisan::call($data['command'])`** tanpa *allowlist* dan tanpa `$this->authorize('manage')`; tabel `scheduled_task_logs` tumbuh tanpa batas (~2.880+ baris/hari) tanpa *pruning*.
- **Perubahan Target**: **Core**. Izinkan eksekusi manual **hanya** berdasarkan ID terindeks dari daftar `$schedule->events()` terdaftar + otorisasi `SUPER-ADMIN` + re-auth sandi + `MassPrunable` 30 hari.

### `FEAT-009` — Database Monitor & Slow Query Telemetry
- **Lokasi Implementasi & Rute**: `DatabaseMonitor.php`, `DatabaseMonitorService.php`, serta di SIDAK: 7 tab `Livewire/System/Database/*`, 13 service `Services/System/Database/*`, `DbMonitorSnapshot` (`db_monitor_snapshots`), `DbSlowQueryLog` (`db_slow_query_logs`), `CaptureDatabaseMonitorSnapshotCommand`, `PruneSlowQueryLogsCommand`.
- **Kelemahan & Ketergantungan SIDAK**: Di Starter tidak ada proteksi `mount()` pada `DatabaseMonitor` maupun `executeVacuum()`. Di SIDAK sudah setara konsol DBA profesional, tetapi memanggil `Cache::flush()` saat me-refresh *materialized view* (menghapus seluruh cache aplikasi!), mengunci driver `pgsql`, dan memuat daftar MV `data_warga_pku` di kode.
- **Perubahan Target**: **Core**. Adopsi konsol telemetri SIDAK di balik `DatabaseInspectorDriverInterface` (dukungan penuh PostgreSQL + degradasi anggun untuk MySQL/SQLite), hapus `Cache::flush()`, dan pindahkan konfigurasi ke `config/database-monitor.php`.

### `FEAT-010` — Backup Center (`backups`, `backup_schedules`)
- **Lokasi Implementasi & Rute**: `BackupCenter.php`, `BackupService.php`, `BackupDatabaseJob.php`, `UploadBackupToCloudJob.php`, `DailyCloudBackupCommand.php` (SIDAK); rute `/system/backup-center`.
- **Kelemahan Aktual**: `BackupService::restore()` murni simulasi kosong; `UploadBackupToCloudJob` mengunggah teks `'dummy backup data'` 17 byte; `BackupCenter::search()` di SIDAK error SQL `file_name`; `BackupMediaJob` memanggil method yang tidak ada; `pg_dump | gzip` menyembunyikan kode gagal `pg_dump`; email pribadi developer tertanam di kode SIDAK.
- **Perubahan Target**: **Core**. Integrasikan langsung dengan `spatie/laravel-backup` (mendukung PG/MySQL/SQLite + enkripsi arsip AES-256), verifikasi checksum ukuran berkas sebelum unggah cloud, hapus email hardcoded, dan sediakan pemulihan via perintah CLI terproteksi.

### `FEAT-015` — Application Configuration & Branding (`web_settings`)
- **Lokasi Implementasi & Rute**: `Livewire/Page/Login/WebSettings.php`, `Models/WebSettings.php`, `WebSettingsController.php`; rute `/web/settings`, `POST /notice/ack`.
- **Kelemahan & Ketergantungan**: Celah unggah file arbitrer di `updateLogoFromBase64()`; celah Stored XSS tanpa authz di `SystemSettingModal::save()`; aktivasi *Maintenance Mode* mengunci admin sendiri karena *bypass secret* dibuang; kolom `type` terkunci `ENUM('link','feature','value')`; string UPT PAL/SELARAS tertanam di Starter.
- **Perubahan Target**: **Core**. Adopsi *bulk cache memoization* `WebSettings` dari SIDAK, perluas skema pengaturan bertipe (`string`, `boolean`, `integer`, `json`, `encrypted`), sanitasi ketat unggahan logo raster (`png/jpg/webp`), tampilkan URL *bypass* maintenance sebelum aktif, dan netralkan seluruh default branding.

### `FEAT-016` — Dynamic Sidebar, Bundled Counters & Smart Navigation
- **Lokasi Implementasi**: `config/sidebar.php`, `SidebarService.php`, `SidebarMenuRegistry.php` (SIDAK), `SidebarCounterBadge.php`, `SmartNavigationService.php` (SIDAK), `SmartNavigationSettings.php` (SIDAK).
- **Kelemahan & Ketergantungan SIDAK**: `SmartNavigationSettings` di SIDAK tidak memiliki cek otorisasi dan rutenya tertulis ganda; `SidebarCounterBadge` di SIDAK mengimpor `FormAnswer` & `KkAnggota`; `SmartNavigationService` menyimpan rute `kependudukan.*`.
- **Perubahan Target**: **Core**. Adopsi `defer.bundle` counter badge dengan kontrak `SidebarCounterResolverInterface` bebas model bisnis, serta `SmartNavigationService` deklaratif dengan proteksi `SUPER-ADMIN` dan anti-*open-redirect*.

### `FEAT-017` — Modular Admin UI System, Progressive Shimmer, Gmail Bulk Selection & Provisioning CLI
- **Lokasi Implementasi**: `resources/views/components/custom/{table,cards,tabs,shimmer,badge,forms,modal}/*`, `WithCustomPagination.php`, `WithBulkAction.php`, `WithTableFilter.php`, `WithProgressiveDeferredLoad.php`, `HasShimmerPlaceholder.php`, `scripts/create-project.sh`.
- **Kelemahan Aktual**: Di Starter, `WithCustomPagination` + `WithBulkAction` memuat seluruh model ke RAM (`->get()`) dan kehilangan status *select-all* saat pindah halaman, serta `WithTableFilter` melanggar PHP 8.5 dan memanggil `Kecamatan::getKecamatanPekanbaru()`. Di SIDAK seluruhnya sudah diperbaiki secara produksi, hanya menyisakan modal `admin-brand-info.blade.php` yang memuat identitas Pemko Pekanbaru.
- **Perubahan Target**: **Core**. Adopsi seluruh komponen tabel modular, *Progressive Shimmer*, dan *Gmail Exclusion Bulk Action* dari SIDAK ke Core tanpa referensi wilayah/instansi, serta perbarui `create-project.sh` v2.

---

## 3. Domain Security Center, Crypto & Activity Log (`FEAT-011`, `FEAT-012`, `FEAT-025`)

### `FEAT-011` — Security Center, Security Policy & IP Firewall
- **Lokasi Implementasi & Rute**: `SecurityCenter.php`, `FirewallService.php`, `SecurityCenterService.php`, `CheckIpBlacklist.php`, `SecurityHeaders.php`, `IamSecuritySetting.php`, `CspViolationReportController.php`; rute `/system/security-center`, `/system/iam/settings`, `POST /api/csp-report`.
- **Model & Tabel**: `IpBlacklist` (`ip_blacklists`), `SecurityEvent` (`security_events`), `IamLoginHistory` (`iam_login_history`), `IamSetting` (`iam_settings`).
- **Kelemahan Aktual**: 18 pengaturan di `IamSecuritySetting` murni *placebo*; `LogFailedLogin` tidak memanggil `FirewallService::blockIp()` sehingga cache `"allowed"` bertahan 5 menit; tidak ada penguncian per akun (`locked_until`); `SIDAK/config/csp.php` mengaktifkan `'unsafe-inline'` & `'unsafe-eval'`; aksi massal di `SecurityCenter` masih sinkron.
- **Perubahan Target**: **Core**. Tegakkan kebijakan sandi/2FA/lockout/sesi dari `IamSetting` saat *runtime*, gabungkan *per-account* + *per-IP* lockout, jalankan aksi massal via `TrackedJob`, dan amankan CSP berbasis *nonce*.

### `FEAT-012` — User Activity Log & Unified Audit Trail
- **Lokasi Implementasi & Rute**: `AdvancedAuditTrail.php` (`/system/advanced-audit-trail`), `UserActivityLogPage.php` (`/system/audit/user-activity` di SIDAK), `IamAuditLogList.php` (`/system/iam/audit-logs`), `Auditable.php`, `RecordsUserActivity.php` (SIDAK), `UserActivityLogger.php` (SIDAK), `AuditPruneArchiveCommand.php` (SIDAK).
- **Kelemahan Aktual**: Terpecah menjadi **7–9 tabel berbeda** (`audit_logs` mati, `advanced_audit_logs`, `user_activity_logs` sinkron walau job tersedia, `iam_audit_logs`, `iam_login_history`, `security_events`, `pii_access_audit_logs`); tombol `clearLogs()` mengizinkan `TRUNCATE` oleh `level >= 4`; rantai hash rusak saat antrean paralel atau saat *pruning*; `audit:prune-archive` tidak pernah dijadwalkan di `Kernel.php`.
- **Perubahan Target**: **Core**. Konsolidasikan menjadi **satu ledger append-only terpartisi bulanan `system_audit_logs`** dengan pipeline antrean asinkron, `CorrelationContextMiddleware`, redaksi otomatis `AuditPiiRedactor`, rantai HMAC per partisi, tanpa fitur `TRUNCATE`, dan arsip terjadwal terenkripsi.

### `FEAT-025` — Encrypted Field & Blind-Index Service (`PiiCryptoService`)
- **Lokasi Implementasi (`SIDAK` only)**: `app/Services/Security/{PiiCryptoService,SensitiveDataService,SensitiveDataAccessPolicy,SensitiveDataAuditLogger}.php`, `config/security.php`.
- **Kelemahan & Ketergantungan SIDAK**: AAD terkunci pada string `'sidak:v1:'`; memuat parser tanggal lahir/gender NIK 16 digit di service inti; bug urutan `if` pada `SensitiveDataAccessPolicy::canViewUnmasked()` memberi izin ekspor ke `WALIKOTA` dan mengabaikan *deny override* IAM.
- **Perubahan Target**: **Configurable Extension**. Ekstrak sebagai `EncryptedFieldService` generik (`AES-256-GCM` + `HMAC-SHA-256` *blind index* + rotasi *keyring*) dengan AAD terkonfigurasi dan otorisasi berbasis permission Spatie (`security.sensitive.reveal`, `security.sensitive.export`).

---

## 4. Domain Cloud Storage, Dynamic Forms, Notifications & Platform Extensions (`FEAT-013`, `FEAT-014`, `FEAT-018` s/d `FEAT-023`, `FEAT-026`, `FEAT-027`)

### `FEAT-013` — Cloud Storage Center & Media Management
- **Lokasi Implementasi & Rute**: `StorageCenter.php`, `StorageService.php`, `CloudStorageManager.php`, `GoogleDriveProvider.php`, `OAuthController.php`, `CloudStorage/{HealthDashboard,ProviderIndex,ProviderForm,ProviderSettings,UploadQueueIndex,CloudFileBrowser}.php`, `MediaController.php`; rute `/system/storage-center`, `/system/cloud-storage/*`.
- **Model & Tabel**: `CloudStorageConnection`, `CloudStorageSetting`, `CloudStorageUpload`, `CloudStorageLog`, `CloudStorageAlert`, `CloudStorageMetric`, `StoragePolicy`, `Media` (`03_storage/*` / `04_IOT_and_system/*`, ditambah 7 model duplikat tak terpakai di `SIDAK/app/Models/CloudStorage/*`).
- **Kelemahan Aktual**:
  1. Hanya `GoogleDriveProvider` yang diimplementasikan (belum ada adapter S3/MinIO maupun Local Flysystem bridge), dan `setCredentials()` mengunci `'created' => time()` sehingga token OAuth kedaluwarsa setelah 1 jam tanpa pernah di-*refresh*.
  2. `OAuthController::callback` tanpa validasi `state` (rentan CSRF) dan tanpa guard `SUPER-ADMIN`; `ProviderForm` membocorkan `client_secret` ke payload JSON Livewire; `download()` memuat seluruh file ke RAM.
  3. `StorageService` memindai tabel terhapus `lltt_*` dan lupa mendaftarkan `users.signature_path` serta logo `web_settings`, sehingga tanda tangan dan logo aktif dianggap *orphaned ghost files*!
  4. `MEDIA_DISK=public` mengekspos lampiran secara terbuka tanpa *signed URL*.
- **Perubahan Target**: **Core**. Bangun abstraksi `StorageDriverContract` terintegrasi Laravel Flysystem (`local`, `s3`, `gcs`/`gdrive`), perbaiki siklus hidup refresh token OAuth + parameter `state`, terapkan *streaming download*, daftarkan seluruh path sah di `RegisteredFileManifestRegistry`, dan wajibkan disk privat + *temporary signed URL* untuk berkas sensitif.

### `FEAT-014` & `FEAT-021` — Multi-Channel Notification Engine & Scheduled Campaigns
- **Lokasi Implementasi & Rute**: `NotificationCenter.php`, `PageNotifikasiList.php`, `NotificationComponent.php`, `WaTemplateIndex.php`, serta di SIDAK: `NotificationOrchestrator.php`, `CampaignService.php`, `DynamicAudienceBuilder.php`, `ProcessNotificationCampaignJob.php`, `DispatchScheduledCampaignsCommand.php`; rute `/system/notification-center`, `/system/whatsapp-templates`, `/web/notification`.
- **Model & Tabel**: `Notification`, `NotificationUserRead`, `NotificationTemplate` (mati di kedua repo!), `WaNotificationTemplate`, `WaNotificationSetting`, `NotificationDelivery`, `NotificationCampaign` & `NotificationCampaignRecipient` (SIDAK).
- **Kelemahan & Ketergantungan SIDAK**: Tabel `notification_templates` menganggur sementara `wa_notification_templates` dipaksa menyimpan konfigurasi *in-app*; kanal Email belum terimplementasi di *orchestrator*; koneksi `'reverb'` hilang dari `config/broadcasting.php`; belum ada preferensi notifikasi per pengguna; `DynamicAudienceBuilder` dan `notification_deliveries.survey_id` di SIDAK terikat pada survei/wilayah Pekanbaru.
- **Perubahan Target**: `FEAT-014` (**Core**): Satukan tabel template multi-kanal, sediakan `InAppChannel`, `MailChannel`, `WhatsAppChannel`, `BroadcastChannel` (Reverb), polymorphic `subject`, dan `user_notification_preferences`. `FEAT-021` (**Configurable Extension**): Ekstrak *Campaign & Audience Segment Engine* dengan `NotificationAudienceExtensionInterface`.

### `FEAT-018`, `FEAT-019`, `FEAT-020` — Dynamic Form Engine, Configurable Workflow & Service Catalog
- **Lokasi Implementasi & Rute**: `ServiceIndex.php`, `ServiceSchemaBuilder.php`, `ServiceStatusManager.php`, `PageDinamisForm.php`, `Api/FormController.php`, `WorkflowService.php` (SIDAK), `DynamicFormRuleParser.php`, `WithDynamicConfiguration.php`, `HasFormSummary.php`; rute `/system/dinamis-form/*`, `/form/s/{slug}/{id?}`, `/api/forms/{slug}/*`.
- **Model & Tabel**: `Form`, `FormSection`, `FormField`, `FormAnswer`, `FormStatus`, `ServiceCatalog`, ditambah di SIDAK: `FormStatusTransition`, `FormAnswerWorkflowState`, `FormAnswerWorkflowHistory`.
- **Kelemahan & Ketergantungan Aktual**:
  1. **Bug Kehilangan Data Skema**: `ServiceSchemaBuilder::saveSchema()` menghapus seluruh section/field dan membuang semua konfigurasi validasi lanjutan, *conditional logic*, serta `depends_on`.
  2. **0% Versioning**: Perubahan formulir langsung memodifikasi struktur aktif tanpa tabel `form_versions`.
  3. **Kesenjangan Builder vs Renderer**: Renderer mendukung 17+ tipe input, tetapi Builder UI hanya menyediakan 9 tipe dan 0 UI untuk *conditional logic* maupun *rules* selain *required*.
  4. **Kebocoran Domain di Kode Inti**: Rumus tangki septik LLTT di `dinamis-field.blade.php`; status armada UPT PAL di `StatusRegistry` Starter; sementara di SIDAK, `FormAnswer` menjadi *God Model* 839 baris, dan `FormController`/`PageDinamisForm` memotong kompas `WorkflowService` demi memanggil `SurveyLifecycleService` (Kelurahan/Kecamatan).
  5. `HasFormSummary` memakai fungsi JSON khusus MySQL yang gagal di PostgreSQL, dan *draft* hanya tersimpan di cache sementara.
- **Perubahan Target**: **Configurable Platform Features (`FEAT-018`, `FEAT-019`, `FEAT-020`)**. Bangun `form_versions` immutable, perbaiki `ServiceSchemaBuilder` agar *non-destructive* dengan dukungan penuh tipe field/validasi/kondisional, simpan *draft* di DB, lepaskan 100% kode LLTT & Kependudukan dari model/blade inti, dan fungsikan `WorkflowService` murni berbasis tabel transisi generik.

### `FEAT-022` & `FEAT-023` — Generic Spreadsheet Import Engine & Streaming Export Engine
- **Lokasi Implementasi (`SIDAK`)**: `UniversalImportWizard.php`, `app/Services/Import/*` (`StreamingSpreadsheetReader`, `HeaderDetectionEngine`, `IntelligentMappingEngine`, `ValidationAndDeduplicationEngine`, `ImportExecutionService`, `FormulaInjectionSanitizer`), `StreamingXlsxWriter.php`, `<x-custom.import.*>`; tabel `import_mapping_profiles`, `import_mapping_profile_versions`, `import_jobs`, `import_files`, `import_mappings`, `import_staging_rows`.
- **Kelemahan & Ketergantungan SIDAK**: `$importJobId` belum `#[Locked]`; `ValidationAndDeduplicationEngine` menyuntikkan `IntelligentRegionResolver` Kota Pekanbaru secara langsung; header `StreamingXlsxWriter` memuat teks Pemko Pekanbaru & belum men-sanitasi formula pada `writeInlineStringCellStr()`; query memakai `COUNT(*) FILTER` khusus PostgreSQL; `ExportUserJob` menulis ke disk publik.
- **Perubahan Target**: **Configurable Platform Extensions**. Ekstrak penuh sebagai mesin impor/ekspor standar platform setelah memisahkan rekonsiliasi wilayah ke antarmuka opsional `LookupReconciliationInterface`, mengunci kepemilikan `ImportJob`, dan menyimpan seluruh hasil ekspor di disk privat.

### `FEAT-026` & `FEAT-027` — Letter Numbering, Private Digital Signature & API Access Keys
- **Lokasi Implementasi**: `LetterFormatIndex.php` + `LetterNumberService.php` (`ProjectStarter`), `SignatureSetting.php` + `SignatureService.php` (keduanya), `AccessKeyList.php` + `AccessKeyService.php` (keduanya).
- **Kelemahan Aktual**: `LetterFormatIndex` belum memeriksa `letter-formats.manage` pada aksi mutasi dan menghapus `created_by` saat edit; `SignatureSetting` memiliki celah eskalasi hak akses (`$isSuperAdmin` tidak `#[Locked]`) dan XSS via `.svg`; `AccessKeyList` salah memanggil `auth()->user()->min_role_level < 8` dan `revokeToken()` tanpa cek kepemilikan.
- **Perubahan Target**: **Configurable Extensions**. Pertahankan ketiganya dengan perbaikan otorisasi per aksi, *raster-only* (`png/webp`) untuk tanda tangan digital di disk privat, dan cakupan *abilities* granular pada manajemen API key.

---

## 5. Inventarisasi Fitur Spesifik Bisnis & Legacy yang Dikeluarkan (`FEAT-029` s/d `FEAT-042`)

Seluruh fitur di bawah ini ditemukan secara nyata di repositori namun **tidak boleh dimasukkan ke `ProjectStarter` Core**:

| ID Fitur | Nama Fitur / Modul | Lokasi Aktual & Tabel Terkait | Alasan Penolakan dari `ProjectStarter` Core |
|---|---|---|---|
| `FEAT-029` | **Built-in Public Website & Public CMS** | `Livewire/Public/*`, `Livewire/System/Public/*`, `layouts/public.blade.php`, `custom-style-public.css`, `public/front-assets/*`, 6 tabel `public_*` | Mengikat aplikasi turunan pada satu template portal publik tertentu (dihapus sesuai Bagian 7 PRD). |
| `FEAT-030` | **Legacy SELARAS / LLTT / PDAM / SIMBG / PATEN Artifacts** | `PdamGeojsonController`, `armada-tracker.js`, `LegacyCustomerImport`, `PetugasImport`, `DokumenSeeder`, `lltt_*` & `paten_*` migrations | Residu historis proyek air limbah/perizinan terdahulu yang menyebabkan kode mati dan error fatal. |
| `FEAT-031` | **SSO Kota Pekanbaru (`sso-auth-pku`)** | `OAuthSSOPKUController`, `OAuthWebViewSSOPKUController`, `config/services.php` (`sso_pku`) | Protokol kustom non-OIDC khusus Pemko Pekanbaru dengan pemetaan atribut warga (`nik`, `rt`, `rw`, `opd`). |
| `FEAT-032` | **Population Data Hub & Household/Building Graph** | `SIDAK/app/Services/Population/*`, `Models/Population/*`, `Kk`, `KkAnggota`, `PageListDataWarga`; 15 tabel (`persons`, `person_*`, `kks`, `kk_anggotas`, `buildings`, dll.) | Struktur basis data kependudukan (NIK, KK, SHDK, domisili warga Pekanbaru) murni bisnis SIDAK. |
| `FEAT-033` | **Temporary NIK / KK Generator** | `SIDAK/app/Models/TemporaryNik.php` (`temporary_niks`), `FormController::generateNIK/KK` | Generator NIK/KK sementara `99...` khusus sensus penduduk lapangan tanpa dokumen kependudukan. |
| `FEAT-034` | **Tiered Survey Verification (RT/RW–Kelurahan–Kecamatan) & BAAS** | `SurveyLifecycleService`, `PageMapWargaList`, `PageDetailBlokSurvey`, `PagePembagianTugasVerifikasi`, `KartuKontrolBaasExport`, `mv_dashboard_data_warga_pku_*` | Alur verifikasi berjenjang kewilayahan dan lembar kontrol BAAS khusus pendataan warga SIDAK. |
| `FEAT-035` | **Survey Anomaly Detection Engine** | `SurveyAnomalyDetectionService`, `PageSurveyAnomalyList`, `form_anomaly_rules`, `form_answer_anomalies` | Deteksi poligon batas kelurahan PostGIS, NIK ganda antar-KK, dan selisih jumlah anggota keluarga. |
| `FEAT-036` | **Daily Survey Recap (`Rekapitulasi Harian`)** | `PageRekapHarian`, `SummaryDataWargaPkuPage`, `SummaryDataWargaPkuMvPage`, `RekapHarianExport` | Rekap progres harian surveyor per Kecamatan/Kelurahan Kota Pekanbaru. |
| `FEAT-037` | **Master Wilayah Hierarchical Cards & RW Tagging Targets** | `MasterWilayahIndex`, `RegionalTargetService`, `WorkingCalendarService`, `regional_rws`, `regional_rw_assignments` | Hierarki `KOTA PEKANBARU → KECAMATAN → KELURAHAN → RW` dan target *tagging* surveyor lapangan. |
| `FEAT-038` | **GIS MapLibre Spatial Command Center & MVT `map_blocks`** | `SpatialMapPage`, `MapBlockManager`, `InternalMapDataProviderController`, `VectorTileController`, `map_blocks`, fungsi SQL `map_blocks_mvt` | Peta blok sensus bangunan PostGIS & verifikasi titik rumah warga khusus kependudukan. |
| `FEAT-039` | **Multi-OPD Integration Hub, Webhook & NIK Matching Center** | `SIDAK/app/Livewire/Opd/*`, `Services/Opd/*`, `OpdCallbackController`, 13 tabel `opd_*` (`opds`, `opd_datasets`, `opd_person_matches`, dll.) | Tata kelola sinkronisasi dataset antar-OPD Pemko dan pencocokan entitas warga berbasis NIK. |
| `FEAT-040` | **Integrasi Sektoral: PBB-P2, AK-1, UMKM, PBG, Dinsos, Pasar** | `OpdDatasetResolverService`, `DataPbbExport`, kolom `buildings.survey_pbb_*`, katalog analitik sektoral | Logika spesifik objek pajak Bapenda PBB-P2, pencari kerja Disnaker AK-1, dan bantuan sosial daerah. |
| `FEAT-041` | **Executive Intelligence Wali Kota, Analytics Studio & Map Cross-Filter** | `ExecutiveIntelligenceDashboard`, `AnalyticsStudioPage`, `MapCrossFilterPage`, `Services/Analytics/*`, 10 tabel `analytics_*` | Dirancang khusus untuk indikator lintas-OPD dan wilayah bagi peran `WALIKOTA` & `ADMIN-OPD` (85%+ terikat tabel `persons` & `opd_*`). |
| `FEAT-042` | **Executive AI Briefing Wali Kota & Surveyor APK Management** | `AiSettingsPage`, `ExecutiveAiAssistant`, `ProactiveIntelligenceService`, `ApkManagement`, `DownloadApkController`, 12 tabel `ai_*` | Asisten briefing eksekutif Wali Kota Pekanbaru (maskot Tanjak, prompt RKA daerah) dan distribusi file `.apk` surveyor lapangan. |
