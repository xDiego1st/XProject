# Core Module — Unified IAM (Identity & Access Management)

## 1. Tujuan Bisnis & Ruang Lingkup
**IAM Center** adalah pusat kendali otorisasi terpadu **xProject** yang memperluas `spatie/laravel-permission` dengan hierarki role numerik `0–100`, izin berbasis grup, pengecualian per pengguna (*allow/deny overrides* dengan masa berlaku), hak akses menu-route, *Feature Flags* 2-lapis, *Access Simulator* deterministik, *Sudo Mode*, serta kebijakan keamanan terpusat. *(Catatan: Fitur `IamAccessRequest*` / `MyAccessRequests` telah sengaja dihapus dari UI, model, dan rute; tabel historis `iam_access_requests*` dipertahankan schema-deprecated secara non-destruktif.)*

---

## 2. Komponen & Traceability Kode

| Lapisan | File Implementasi Aktual |
| :--- | :--- |
| **Platform IAM Core** | `app/Platform/Iam/{UnifiedAuthorizationService,IamCacheManager,FeatureFlagService,IamSimulatorService,SudoModeService,EnforceMenuRouteAccess,IamAccessMiddleware,FeatureFlagMiddleware,CheckFeatureFlag,MenuAccessRegistry,SidebarMenuRegistry}.php` |
| **Models (11 tabel aktif + 2 schema-deprecated)** | Kanonis: `app/Platform/Iam/{Role,Permission,IamPermissionGroup,IamUserOverride,IamRoleMenuPermission,IamFeatureFlag,IamFeatureFlagTarget,IamSetting,IamUserScope}.php` (plus proxy di `app/Models/Iam/*` & `App\Models\{Role,Permission}`). *(Tabel historis `iam_access_requests` & `iam_access_request_comments` di migrasi `0001_01_02_000000` tidak lagi memiliki model/rute aktif; model orphan lama telah dihapus di Stage 2.)* |
| **12 Livewire Pages (`/system/iam/*`)** | `app/Livewire/System/Iam/{IamAccessManager,IamRoleList,IamRoleDetail,IamPermissionList,IamPermissionGroupManager,IamUserOverrideManager,IamFeatureFlagList,IamFeatureFlagDetail,IamUserScopeManager,IamAuditLog,IamSimulator,IamSecuritySetting}.php` |
| **Legacy Service Shims & DTOs** | Shims: `app/Services/Iam/{AuthorizationService,EffectivePermissionService,IamSimulatorService}.php`. DTO: `app/Platform/Iam/Dto/{EffectivePermissionResult,SimulationResult,TraceStep}.php`. |
| **Routes & Migration** | `routes/web.php:182-198`, `database/migrations/0001_01_02_000000_create_unified_iam_and_feature_flags_tables.php` |

---

## 3. Peta 12 Halaman IAM Center (`/system/iam/*`)

Seluruh 12 rute aktif di bawah `/system/iam/*` dibungkus middleware `['auth', AuthenticateSession, 'verified', 'ensure.has.set.profile', 'menu.access', 'iam.permission']` (**M7:** seluruh komponen dimigrasi ke ToastMagic via `WithSweetAlert`, SweetAlert2 `$confirmAction`/`$confirmBulkAction`, & `<x-custom.forms.select2>`; **Stage 1:** seluruh celah otorisasi mutasi `Gate::authorize('iam.manage')` + `#[Locked]` telah ditutup dan diuji di `Stage1IamAndLivewireHardeningTest`).

| Halaman / Route | Komponen Livewire | Status Terverifikasi |
| :--- | :--- | :--- |
| `/system/iam/access` | `IamAccessManager` | **Implemented.** `Gate::authorize('iam.manage')`, hierarki `canManageRole`, `#[Locked]`, ToastMagic. |
| `/system/iam/roles` & `/{id}` | `IamRoleList`, `IamRoleDetail` | **Implemented.** Create Role mandiri (Stage 3), Sudo Mode & guard `SUPER-ADMIN` `level=100` (Stage 1), Select2 & ToastMagic (M7). |
| `/system/iam/permissions` | `IamPermissionList` | **Implemented.** `Gate::authorize('iam.manage')`, `#[Locked]`, Select2 & ToastMagic. |
| `/system/iam/permission-groups` | `IamPermissionGroupManager` | **Implemented.** CRUD grup izin, `WithProgressiveDeferredLoad`, Select2 & ToastMagic. |
| `/system/iam/overrides` | `IamUserOverrideManager` | **Implemented.** `Gate::authorize('iam.manage')`, `#[Locked]`, allow/deny override + expiry, Select2 & ToastMagic. |
| `/system/iam/feature-flags` & `/{id}` | `IamFeatureFlagList`, `IamFeatureFlagDetail` | **Implemented.** Tier 1 + Tier 2 targeting scoped `flagId`, `#[Locked]`, Select2 & ToastMagic. |
| `/system/iam/scopes` | `IamUserScopeManager` | **Implemented.** Gated `feature:module.organization_scope`, `WithProgressiveDeferredLoad`, ToastMagic. |
| `/system/iam/simulator` | `IamSimulator` | **Implemented.** Menggunakan `UnifiedAuthorizationService::explain()`, Select2 & ToastMagic. |
| `/system/iam/audit-logs` | `IamAuditLog` | **Implemented.** `SystemAuditLog` stream `STREAM_IAM`, `WithProgressiveDeferredLoad`, `Gate::authorize('iam.view')`. |
| `/system/iam/settings` | `IamSecuritySetting` | **Implemented.** Seluruh 18 kebijakan `SecurityPolicyEnforcer` ditegakkan di runtime, Sudo Mode, `revokeAllSessions()` penuh, Select2 & ToastMagic. |
| *`/system/iam/access-requests` & `/account/access-requests`* | *`IamAccessRequestList`, `IamAccessRequestDetail`, `MyAccessRequests`* | **Removed (Retired).** Dihapus permanen dari rute, sidebar, model, & seeder (`Step1AdminUxAndContractsTest`, `Stage1IamAndLivewireHardeningTest`). |

---

## 4. Catatan Performa & Arsitektur IAM
- **12 dari 14 halaman IAM belum memakai `WithProgressiveDeferredLoad`** (hanya `IamAuditLog` dan `IamUserScopeManager` yang sudah defer/shimmer).
- **Soft-Delete + Unique Collision:** `iam_user_overrides` (`UQ(user_id, permission_id)`) dan `iam_user_scopes` (`UQ(user_id, scope_type, scope_value)`) memiliki `SoftDeletes` + `UNIQUE` non-parsial, sehingga override/scope yang di-soft-delete menghalangi re-grant pasangan yang sama.

---

## 5. Dokumen Terkait
- [Permissions, Policies & Middleware Matrix](permissions.md)
- [Authorization Mechanism](../../mechanisms/authorization.md)
- [Security Audit Findings](../../security/audit-findings.md)
