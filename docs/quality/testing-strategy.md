# Testing Strategy & Coverage Inventory

## 1. Tujuan & Ruang Lingkup
Dokumen ini menginventarisasi seluruh **101 file pengujian (~507 test methods)**, konfigurasi isolasi `phpunit.xml`, 12 seeder, dan 4 factory di **xProject**, menilai keamanan isolasi test suite, serta memetakan area kritis yang belum memiliki pengujian (*coverage blind spots*).

> **Catatan Keterbatasan Read-Only Audit:** Sesuai Phase 0.1 & Phase 7.3, suite PHPUnit **tidak dieksekusi** selama audit ini karena inspeksi statis menemukan **7 file test yang menulis berkas sementara ke direktori `storage/` riil workspace** (termasuk symlink sementara ke `.env` di dalam `try/finally`). Seluruh temuan di bawah ini 100% terverifikasi melalui inspeksi statis penuh terhadap 101 file test.

---

## 2. Konfigurasi & Isolasi Test Environment (`phpunit.xml` & `tests/TestCase.php`)

- **Database & State Isolation (`phpunit.xml:22-30`):** `APP_ENV=testing`, `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`, `CACHE_DRIVER=array`, `SESSION_DRIVER=array`, `QUEUE_CONNECTION=sync`, `MAIL_MAILER=array`, `TELESCOPE_ENABLED=false`.
- **Database Traits:** `RefreshDatabase` (51 file), `DatabaseTransactions` (35 file), tanpa trait DB (14 file — 5 Unit + 9 Feature arsitektur/boot/CLI).
- **2 Celah Isolasi Lingkungan Testing:**
  1. **7 Test Menulis ke `storage/` Riil Workspace** (`SchedulerTaskAndQueueTest`, `SystemHealthMaintenanceLogTest`, `SchedulerTaskLifecycleTest`, `DatabaseMonitorAndBackupTest`, `StorageCenterAndVaultTest`, `Phase5StorageBoundaryRegressionTest`, `SignatureManagementTest`): seluruhnya membersihkan via `finally`, namun terminasi mendadak (`SIGKILL`) dapat meninggalkan file uji atau **symlink ke `.env`** di `storage/logs/` atau `storage/app/exports/`.
  2. **`phpunit.xml` tidak menyetel `BROADCAST_CONNECTION=null` & `WA_NOTIFICATIONS_ENABLED=false`**, sehingga mewarisi nilai `.env` lokal apabila tidak di-fake per test.

---

## 3. Inventaris 101 File Test Berdasarkan Domain

| Domain Pengujian | File | Estimasi Test | Cakupan Utama |
| :--- | :---: | :---: | :--- |
| **Auth, Fortify, Jetstream, Profile & User Management** | 19 | ~69 | Web auth, OTP hardening, foto profil, role visibility scoping, bulk trash, 2FA, password reset |
| **System Operations, Audit, Queue, Scheduler, Backup, Security** | 16 | ~116 | Audit ledger & HMAC, DB monitor & CLI backup restore, health/maintenance/logs, scheduler RCE allowlist, queue lifecycle, security center |
| **UI, Layout, Sidebar, Theme, Tables, Errors** | 16 | ~57 | Smart navigation, 15 error pages, dark mode, card headers, sidebar persistence/expand, modal client-side, cleanup assets |
| **Dynamic Forms & Service Catalog** | 10 | ~47 | Versioning, builder, UI & Form API, auto-fill, service catalog, preview modal, `forms:update` |
| **Platform Extensions (Import, OrgScope, Visitor/ShortUrl, DocNum, AccessKeys)** | 7 | ~43 | Streaming import/export security, org scope, visitor & short URL, letter number, access keys, modularity |
| **Platform CLI, Architecture, DB Boot, Digital Signature, Misc** | 8 | ~35 | `platform:init` & `create-project.sh`, `ZeroDomainContaminationTest`, `FreshMigrationBootTest`, `/up`, digital signature |
| **IAM & Authorization** | 6 | ~34 | `UnifiedIamEngineTest`, `IamCenterUiTest`, `AuthorizationEngineTest`, sidebar authz, API tokens |
| **Security & Crypto** | 5 | ~30 | AES-256-GCM & blind index, CSP, firewall reset command, login redirect, IDOR |
| **Notifications & WhatsApp** | 4 | ~40 | Notification orchestrator & campaigns, WA templates, inbox list |
| **Storage & Cloud Vault** | 4 | ~23 | Storage center, Media Vault, CloudStorageManager, boundary regression |
| **Base (`tests/TestCase.php`) + Unit Tests (`tests/Unit/`, 6 file)** | 6 (+1) | 17 | Hanya 5 unit test service (`Backup`, `AutoFill`, `LetterNumber`, `Storage`, `SystemHealth`) + `ExampleTest` |
| **TOTAL** | **101** | **~507** | **Unit: 6 file (~17 test) | Feature: 94 file (~490 test) | Base: 1** |

---

## 4. Critical Testing Blind Spots (Area Penting Tanpa Pengujian)

Celah berikut secara langsung menjelaskan mengapa bug kritis pada audit ini lolos ke repositori:
1. **REST API Controllers (0% test untuk 6 controller):** `Api\UserController`, `Api\RoleController`, `Api\NotificationController`, `Api\GeocodeController`, `Api\DashboardController`, dan `Api\BaseController` **tidak memiliki satu pun test**.
2. **Negative Authorization Tests pada IAM & Bulk Mutations:** Tidak ada test yang memastikan user dengan read-only `iam.view` ditolak (`403`) oleh `IamAccessManager::savePermissions`, `IamUserOverrideManager::toggleDenyOverride`, `IamPermissionList::saveCategory`, serta non-SUPER-ADMIN ditolak menaikkan role ke level 100 di `IamRoleDetail` / `IamAccessRequestDetail`.
3. **11 dari 23 Policies Tanpa Unit Test Langsung:** `AuditTrailPolicy`, `FormSubmissionPolicy`, `HealthPolicy`, `MaintenancePolicy`, `MediaPolicy`, `NotificationCenterPolicy`, `PagePolicy`, `QueueMonitorPolicy`, `SchedulerMonitorPolicy`, `StoragePolicy`, `SystemSettingPolicy`.
4. **5 Web Controllers Tanpa Test Langsung:** `OtpPasswordResetController`, `SignatureController`, `WebSettingsController`, `BlockedController`, `ImageEditorController`.
5. **Browser / E2E Testing (0%):** Tidak ada Playwright/Dusk test untuk memverifikasi strict CSP produksi terhadap Alpine/Livewire, inline handlers, dan ToastMagic.
6. **Defisit Factory (~5% cakupan):** Hanya 3 dari 60+ model memiliki factory (`User`, `Backup` [broken], `FormAnswer`); `UserFactory` mengimpor `App\Models\Team` yang tidak eksis.

---

## 5. Rekomendasi Peningkatan Strategi Pengujian
1. Wajibkan `Storage::fake()` / `sys_get_temp_dir()` pada 7 test yang saat ini menyentuh `storage/` riil, dan tambahkan `BROADCAST_CONNECTION=null` + `WA_NOTIFICATIONS_ENABLED=false` di `phpunit.xml`.
2. Tambahkan suite **Security Regression Tests** untuk setiap temuan `SEC-C01`..`SEC-C12` & seluruh 35 endpoint REST API.
3. Perbaiki `BackupFactory` & `UserFactory`, serta bangun Factory untuk entitas inti (`Role`, `IamFeatureFlag`, `Notification`, `Form`, `FormSubmission`, `OrganizationUnit`, `ImportJob`).
4. Tambahkan browser smoke test (Playwright/Dusk) dengan `APP_ENV=production` + CSP aktif untuk menjamin 0 pelanggaran CSP di runtime.

---

## 6. Dokumen Terkait
- [Code Quality Audit](code-quality.md)
- [Security Audit Findings](../security/audit-findings.md)
- [Local Setup & Testing Rules](../development/local-setup.md)
