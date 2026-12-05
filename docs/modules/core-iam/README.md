# Core Module — Unified IAM (Identity & Access Management)

## 1. Tujuan Bisnis & Ruang Lingkup
**IAM Center** adalah pusat kendali otorisasi terpadu **xProject** yang memperluas `spatie/laravel-permission` dengan hierarki role numerik `0–100`, izin berbasis grup, pengecualian per pengguna (*allow/deny overrides* dengan masa berlaku), hak akses menu-route, *Feature Flags* 2-lapis, *Access Requests*, *Access Simulator* deterministik, *Sudo Mode*, serta kebijakan keamanan terpusat.

---

## 2. Komponen & Traceability Kode

| Lapisan | File Implementasi Aktual |
| :--- | :--- |
| **Platform IAM Core** | `app/Platform/Iam/{UnifiedAuthorizationService,IamCacheManager,FeatureFlagService,IamSimulatorService,SudoModeService,EnforceMenuRouteAccess,IamAccessMiddleware,FeatureFlagMiddleware,CheckFeatureFlag,MenuAccessRegistry,SidebarMenuRegistry}.php` |
| **Models (13 tabel aktif + 3 orphan)** | Kanonis: `app/Platform/Iam/{Role,Permission,IamPermissionGroup,IamUserOverride,IamRoleMenuPermission,IamFeatureFlag,IamFeatureFlagTarget,IamSetting,IamAccessRequest,IamAccessRequestComment,IamUserScope}.php` (plus 12 proxy di `app/Models/Iam/*` & 2 proxy `App\Models\{Role,Permission}`). **Orphan (tabel tidak ada di migrasi):** `IamPermissionGroupItem`, `IamRoleMetadata`, `IamRoutePermission`. |
| **14 Livewire Pages (`/system/iam/*`)** | `app/Livewire/System/Iam/{IamAccessManager,IamRoleList,IamRoleDetail,IamPermissionList,IamPermissionGroupManager,IamUserOverrideManager,IamFeatureFlagList,IamFeatureFlagDetail,IamUserScopeManager,IamAccessRequestList,IamAccessRequestDetail,IamAuditLog,IamSimulator,IamSecuritySetting}.php` |
| **Legacy Service Shims & DTOs** | Shims: `app/Services/Iam/{AuthorizationService,EffectivePermissionService,IamSimulatorService}.php`. DTO aktif yang diimpor balik oleh Platform: `app/Services/Iam/{EffectivePermissionResult,SimulationResult,TraceStep}.php`. |
| **Routes & Migration** | `routes/web.php:182-198`, `database/migrations/0001_01_02_000000_create_unified_iam_and_feature_flags_tables.php` |

---

## 3. Peta 14 Halaman IAM Center (`/system/iam/*`)

Seluruh 14 rute di bawah `/system/iam/*` dibungkus middleware `['auth', AuthenticateSession, 'verified', 'menu.access', 'iam.permission']` (**perhatian:** `iam.permission` tanpa argumen default hanya mengecek **`iam.view`**!).

| Halaman / Route | Komponen Livewire | Status & Catatan Kritis |
| :--- | :--- | :--- |
| `/system/iam/access` | `IamAccessManager` | **CRITICAL [C-1]:** `savePermissions()` tidak mengecek `iam.manage`/hierarki — user `iam.view` dapat menyinkronkan semua permission ke rolenya sendiri. |
| `/system/iam/roles` & `/{id}` | `IamRoleList`, `IamRoleDetail` | **CRITICAL [C-2]:** `IamRoleDetail::updateRole()` tidak mengecek `SUPER-ADMIN`/hierarki saat menyetel `level=100` (hanya Sudo password aktor sendiri). Tidak ada fitur *Create Role* mandiri (hanya *Clone*). |
| `/system/iam/permissions` | `IamPermissionList` | **High [H-6] & Bug [L-4]:** `saveCategory()` tanpa cek `iam.manage`; `createPermission($name)` memanggil `$this->validate(['name' => ...])` tanpa properti publik `$name`. |
| `/system/iam/permission-groups` | `IamPermissionGroupManager` | **Implemented** (CRUD grup izin & urutan; aman memakai guard `Schema::hasTable` untuk tabel orphan `iam_permission_group_items`). |
| `/system/iam/overrides` | `IamUserOverrideManager` | **CRITICAL [C-4]:** `toggleDenyOverride()` tanpa cek `iam.manage`/`iam.overrides`; UI hanya mengelola efek `deny` (model mendukung `allow` + `expires_at`). |
| `/system/iam/feature-flags` & `/{id}` | `IamFeatureFlagList`, `IamFeatureFlagDetail` | **Implemented (Medium [M-6]):** mendukung Tier 1 + Tier 2 targeting (user/role/conditions/rollout %). `removeTarget($id)` di `IamFeatureFlagDetail:149` tidak membatasi `where('feature_flag_id', $this->flagId)` dan `$flagId` tidak `#[Locked]`. |
| `/system/iam/scopes` | `IamUserScopeManager` | **Implemented** (gated `feature:module.organization_scope`, otorisasi `view`/`manage` lengkap, memakai `WithProgressiveDeferredLoad`). |
| `/system/iam/access-requests` & `/{id}` | `IamAccessRequestList`, `IamAccessRequestDetail` | **CRITICAL [C-2] & Incomplete:** admin dapat meninjau/menyetujui, tetapi **tidak ada UI/endpoint pengajuan bagi requester** (`IamAccessRequest::create` = 0 temuan) dan `approve()` tidak memblokir non-SUPER-ADMIN / self-approval untuk role `SUPER-ADMIN`. |
| `/system/iam/simulator` | `IamSimulator` | **Implemented** (memakai `UnifiedAuthorizationService::explain()`; catatan minor: baris `57-59` masih hardcode cek TTD untuk role `USER`). |
| `/system/iam/audit-logs` | `IamAuditLog` | **Implemented** (menampilkan `SystemAuditLog` stream `STREAM_IAM`, terlindungi `Gate::authorize('iam.view')`). |
| `/system/iam/settings` | `IamSecuritySetting` | **Partially Implemented (High [H-5]):** menyimpan 18 kebijakan keamanan & menghitung Posture Score, tetapi **8 kebijakan tidak memiliki penegakan runtime**, `ip_whitelist` terbalik, dan `revokeAllSessions()` tidak mencabut PAT/remember_token. |

---

## 4. Catatan Performa & Arsitektur IAM
- **12 dari 14 halaman IAM belum memakai `WithProgressiveDeferredLoad`** (hanya `IamAuditLog` dan `IamUserScopeManager` yang sudah defer/shimmer).
- **Soft-Delete + Unique Collision:** `iam_user_overrides` (`UQ(user_id, permission_id)`) dan `iam_user_scopes` (`UQ(user_id, scope_type, scope_value)`) memiliki `SoftDeletes` + `UNIQUE` non-parsial, sehingga override/scope yang di-soft-delete menghalangi re-grant pasangan yang sama.

---

## 5. Dokumen Terkait
- [Permissions, Policies & Middleware Matrix](permissions.md)
- [Authorization Mechanism](../../mechanisms/authorization.md)
- [Security Audit Findings](../../security/audit-findings.md)
