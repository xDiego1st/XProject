# Core IAM — Permissions, Policies & Route Access Matrix

## 1. Tujuan & Ruang Lingkup
Dokumen ini mencatat secara lengkap hierarki role baku, seluruh **23 Eloquent Policies**, perilaku `Gate::before`, seeder permission (~108 izin), serta pemetaan middleware rute pada **xProject**.

---

## 2. Skala Role Bawaan (`config/platform.php:29-34`)

| Role | Level Numerik | Sifat | Hak Akses Utama |
| :--- | :---: | :--- | :--- |
| `SUPER-ADMIN` | `100` | System Role (protected) | Bypass seluruh `Gate::before` & `UnifiedAuthorizationService` kecuali 6 ability sensitif (`delete`, `forceDelete`, `force_delete`, `restore`, `changeRole`, `createWithPayload`) yang tetap dievaluasi oleh Policy. |
| `ADMIN` | `80` | System Role | Administrasi operasional & sistem sesuai izin yang diberikan; dapat mengelola role dengan `level < 80`. |
| `MANAGER` | `50` | System Role | Pengelolaan operasional tingkat manajerial sesuai izin; dapat mengelola role dengan `level < 50`. |
| `USER` | `10` | System Role (default) | Pengguna standar pada Adaptive Dashboard Shell; dilarang memiliki `signature.*` (kecuali diubah di `ttd.allowed_roles`). |

> **Catatan Seeder (`database/seeders/RolesAndPermissionsSeeder.php`):** Menanamkan ~108 permission pada guard `web`, termasuk beberapa duplikasi penamaan legacy (`user.*` berdampingan dengan `users.*`, `surveys.*` & `formanswer.*` berdampingan dengan `forms.*`) serta izin untuk ekstensi phantom `workflow.*` (`workflow.view`, `workflow.manage`, `workflow.transition`).

---

## 3. Katalog Lengkap 23 Eloquent Policies (`app/Policies/*`)

### A. 17 Policy Inti (`PlatformCoreServiceProvider.php:57-75,149`)
| # | Policy Class | Target Model / Binding | Basis Evaluasi Otorisasi | Status & Catatan |
| :---: | :--- | :--- | :--- | :--- |
| 1 | `AuditTrailPolicy` | `AuditTrailPolicy` | `audit.logs.view`, `audit.logs.export` | Permission-based |
| 2 | `BackupPolicy` | `Backup` | `system.backup.view\|manage` | Permission-based |
| 3 | `DatabaseMonitorPolicy` | `DatabaseMonitorPolicy`, `DbMonitorSnapshot` | `system.database.view\|manage` | Permission-based (+ Sudo di UI) |
| 4 | `FormAnswerPolicy` | `FormAnswer` | `formanswer.*` / `forms.*` + `ScopeUser::canAccess()` | Fallback owner/ADMIN bila exception |
| 5 | `HealthPolicy` | `HealthPolicy` | `system.overview.view`, `system.maintenance.manage` | Permission-based |
| 6 | `MaintenancePolicy` | `MaintenancePolicy` | `system.maintenance.manage` | Permission-based (+ Sudo di UI) |
| 7 | `MediaPolicy` | `Spatie\...\Media` | **Fail-closed:** delegasi ke policy model pemilik atau `isDirectOwner` / `media.manage` / `storage.center.view` | Hardened |
| 8 | `NotificationCenterPolicy` | `NotificationCenterPolicy` | **Hardcoded roles:** `viewAny` (`SUPER-ADMIN\|ADMIN`), `broadcast` (`SUPER-ADMIN`) | Belum permission-based |
| 9 | `PagePolicy` | `Gate::define('page.access')` | `config/page-access.php` (`web-settings => ['SUPER-ADMIN']`) | Dipakai di `WebSettings::mount()` |
| 10 | `QueueMonitorPolicy` | `QueueMonitorPolicy` | **Hardcoded roles:** `viewAny` (`SUPER-ADMIN\|ADMIN`), `manage` (`SUPER-ADMIN`) | Belum permission-based |
| 11 | `ScheduledTaskLogPolicy` | `ScheduledTaskLog` | `system.scheduler.view\|run` | Permission-based |
| 12 | `SchedulerMonitorPolicy` | `SchedulerMonitorPolicy` | `system.scheduler.view\|run` | Permission-based (+ Sudo + Allowlist) |
| 13 | `SecurityCenterPolicy` | `SecurityCenterPolicy` | `security.center.view\|manage`, `security.sessions.manage` | Permission-based |
| 14 | `StoragePolicy` | `StoragePolicy` | `storage.center.view\|manage` | Permission-based |
| 15 | `SystemManagementPolicy` | `SystemManagement` (dummy model) | `system.overview.view`, `system.maintenance.manage` | Permission-based |
| 16 | `SystemSettingPolicy` | `SystemSettingPolicy` | `settings.view\|manage` | Permission-based |
| 17 | `UserPolicy` | `User` | Hierarki `canManage()`, anti-self-delete/demotion, Sudo Mode untuk `SUPER-ADMIN` | **Missing methods:** `toggleStatus` & `changePassword` (dipanggil `Api/UserController`!) |

### B. 6 Policy Ekstensi (Diregistrasi oleh `PlatformExtensionsServiceProvider` saat `boot()`)
| # | Policy Class | Ekstensi Pemilik | Basis Evaluasi & Catatan |
| :---: | :--- | :--- | :--- |
| 18 | `FormSubmissionPolicy` | `dynamic_forms` | Owner + draft/rejected checks + `forms.submissions.*` |
| 19 | `ImportJobPolicy` | `import_export` | `imports.*` + `adapter->authorizeAccess()` + `created_by` + blokir delete saat aktif |
| 20 | `LetterFormatPolicy` | `document_numbering` | Cek Tier 1 + Tier 2 `module.document_numbering` + `letter-formats.view\|manage` |
| 21 | `OrganizationUnitPolicy` | `organization_scope` | Cek Tier 1 + Tier 2 `module.organization_scope` + `organization_scope.view\|manage` |
| 22 | `PersonalAccessTokenPolicy` | `api_access_keys` | Cek Tier 1 + Tier 2 `module.api_access_keys` + `access-keys.manage` atau owner |
| 23 | `ServiceCatalogPolicy` | `service_catalog` | Cek Tier 2 `module.service_catalog` saja (tanpa Tier 1 `config()`) + `services.view\|manage` |

> **Anomali `Gate::before` (`PlatformCoreServiceProvider.php:137-147`):** Untuk `SUPER-ADMIN`, `Gate::before` mengembalikan `true` langsung pada `viewAny`/`view`/`create`/`update` sehingga melewatkan `isModuleEnabled()` pada policy ekstensi, tetapi mengembalikan `null` pada `delete`/`restore`/`forceDelete` sehingga `isModuleEnabled()` tetap jalan.

---

## 4. Dokumen Terkait
- [Core IAM Overview](README.md)
- [Authorization Mechanism](../../mechanisms/authorization.md)
- [Security Recommendations](../../security/recommendations.md)
