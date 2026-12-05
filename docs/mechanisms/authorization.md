# Authorization Mechanism (Unified IAM, Policies, Gates & Route Protection)

> [!NOTE]
> **Pembaruan Status Pasca Stage 1–5 & Campaign M1–M9 (5 Desember 2026):** Seluruh celah otorisasi pada Tabel Bagian 4 (`SEC-C01`..`SEC-C12`, `SEC-H01`..`SEC-H16`, `SEC-M07`) telah ditutup dan diuji di PHPUnit (**31 Policies**, `Stage1IamAndLivewireHardeningTest`, `AllPoliciesCoverageTest`, `M5SopAndAuthHardeningTest`, `M6MemoizationAndBulkAuthzTest`). Komponen `IamAccessRequest*` / `MyAccessRequests` telah sengaja dihapus (*retired*), sementara `ServiceStatusManager` (SOP), `FormBuilderEditor`, dan `FormSubmissions` (bulk authz) menerapkan `Gate::authorize(...)` + `#[Locked]`. Tabel Bagian 4 tetap dipertahankan sebagai dokumentasi forensik baseline.

## 1. Tujuan & Ruang Lingkup
Dokumen ini memaparkan arsitektur internal otorisasi **xProject**, mulai dari mesin evaluasi 6-tahap `UnifiedAuthorizationService`, hierarki role `0–100`, **31 Eloquent Policy** (17 core + 14 ekstensi), `Gate::before`, proteksi menu/route, Sudo Mode, hingga catatan kesenjangan proteksi baseline yang telah diremediasi.

**Referensi Implementasi Utama:**
- `app/Platform/Iam/{UnifiedAuthorizationService,IamCacheManager,FeatureFlagService,IamSimulatorService,SudoModeService,EnforceMenuRouteAccess,IamAccessMiddleware,FeatureFlagMiddleware,MenuAccessRegistry,SidebarMenuRegistry}.php`
- `app/Providers/PlatformCoreServiceProvider.php`
- `app/Policies/*` (31 policy)
- `app/Models/User.php` (`highestRoleLevel()` dengan request-level memoization M6)
- `config/{platform,permission,roles,page-access}.php`

---

## 2. Alur Evaluasi 6-Tahap `UnifiedAuthorizationService`

`User::checkPermissionTo()` (`app/Models/User.php:109-121`) dan `User::hasPermissionTo()` (`:126-133`) mengalihkan seluruh pengecekan Spatie ke `UnifiedAuthorizationService::hasPermission()`, sehingga aplikasi, middleware, dan `IamSimulator` berbagi satu sumber kebenaran.

```mermaid
flowchart TD
    START["hasPermission(User, Permission)"]
    S1{"1. SUPER-ADMIN atau highestRoleLevel >= 100?"}
    S2{"2. Active DENY Override atau TTD Role Restriction?"}
    S3{"3. Active ALLOW Override (and Tier-1 ext enabled)?"}
    S4{"4. Dimiliki Role via role_has_permissions?"}
    S5{"5. Diblokir Feature Flag (Tier 1 / Tier 2)?"}
    ALLOW["ALLOW"]
    DENY["DENY (Fail-Closed)"]

    START --> S1
    S1 -- "Ya" --> ALLOW
    S1 -- "Tidak" --> S2
    S2 -- "Ya" --> DENY
    S2 -- "Tidak" --> S3
    S3 -- "Ya" --> ALLOW
    S3 -- "Tidak" --> S4
    S4 -- "Tidak" --> DENY
    S4 -- "Ya" --> S5
    S5 -- "Ya" --> DENY
    S5 -- "Tidak" --> ALLOW
```

### Detail Internal Penting
- **Skala Hierarki Role (`config/platform.php:29-34`)**: `SUPER-ADMIN = 100`, `ADMIN = 80`, `MANAGER = 50`, `USER = 10`. `User::canManage()` (`User.php:506-513`) mengizinkan `SUPER-ADMIN` mengelola siapa saja, sedangkan role lain wajib memiliki `highestRoleLevel() > target->highestRoleLevel()`.
- **Caching Tanpa `Cache::tags` (`IamCacheManager.php`)**: menggunakan kunci berversi driver-agnostik (`iam:v{g}:u:{uid}:v{uv}:effective`) agar aman di driver `file`/`database`/`redis`. TTL cache otomatis dibatasi sampai waktu `expires_at` terdekat dari override aktif (`UnifiedAuthorizationService.php:400-409`).
- **Pengecualian Policy pada `User::checkPermissionTo()` & `Gate::before` (`PlatformCoreServiceProvider.php:137-147`)**: untuk 6 ability sensitif (`delete`, `forceDelete`, `force_delete`, `restore`, `changeRole`, `createWithPayload`), `Gate::before` mengembalikan `null` sehingga `UserPolicy` tetap mengeksekusi aturan anti-hapus-diri, hierarki, dan Sudo Mode meski aktornya `SUPER-ADMIN`.
- **Sudo Mode (`SudoModeService.php`)**: memverifikasi timestamp `session('auth.password_confirmed_at')` dengan masa berlaku **10 menit** (`TTL_MINUTES = 10`) untuk aksi destruktif/sensitif (ubah role `SUPER-ADMIN`, edit `IamSecuritySetting`, kill koneksi DB, VACUUM, mode maintenance, eksekusi manual scheduler).

---

## 3. Lapisan Proteksi Route, Menu & Policy

1. **Middleware `menu.access` (`EnforceMenuRouteAccess.php`)**:
   - Mengecualikan 7 rute dasar (`home`, `admin.dashboard`, `admin.profile.*`, `admin.account.my-activity`, `notice.ack`).
   - Memeriksa: (0) feature flag ekstensi (berlaku juga bagi `SUPER-ADMIN`), (1) bypass `SUPER-ADMIN`, (2) aturan eksplisit `iam_role_menu_permissions`, (3) `iam_route_permissions` (jika tabel ada — saat ini tabel tidak ada di migrasi!), (4) `MenuAccessRegistry::ROUTE_REQUIRED_PERMISSIONS`, (5) guard `/system/*` bagi non-ADMIN (`level < 80`) tanpa `menu.system_center`.
2. **Middleware `iam.permission` / `iam.access` (`IamAccessMiddleware.php`)**:
   - Dipasang di grup `/system/iam/*` (`routes/web.php:182`) **tanpa argumen parameter**, sehingga secara default hanya memeriksa izin baca **`iam.view`** (bukan `iam.manage`).
3. **23 Eloquent Policies (`app/Policies/*`)**:
   - 17 policy inti didaftarkan di `PlatformCoreServiceProvider.php:57-75` + `Gate::define('page.access', [PagePolicy::class, 'access'])`.
   - 6 policy ekstensi didaftarkan saat `boot()` masing-masing ekstensi (`FormSubmissionPolicy`, `ImportJobPolicy`, `LetterFormatPolicy`, `OrganizationUnitPolicy`, `PersonalAccessTokenPolicy`, `ServiceCatalogPolicy`).
   - *Catatan:* `NotificationCenterPolicy` dan `QueueMonitorPolicy` masih *hardcode* pengecekan nama role (`SUPER-ADMIN`/`ADMIN`) alih-alih permission IAM.

---

## 4. Audit Pembatasan UI vs. Backend (Jejak Baseline — Telah Diremediasi di Stage 1 & M5/M6)

Audit awal membuktikan beberapa pembatasan kritis hanya ada di sisi UI atau belum lengkap di backend. **Seluruh temuan pada tabel di bawah telah ditutup** melalui `Gate::authorize(...)`, `#[Locked]`, allowlist method, persistent Livewire middleware, fail-closed `WithBulkAction` (`FormSubmissions::authorizeBulkAction()`), serta scoping `form_id` pada `ServiceStatusManager` (`M5`). *(Catatan: `IamAccessRequestDetail` yang tercantum pada baris historis `SEC-C02` telah dihapus secara permanen dari aplikasi.)*

| Komponen / Endpoint | Proteksi UI / Route | Celah Backend Terverifikasi | Severitas |
| :--- | :--- | :--- | :---: |
| `IamAccessManager::savePermissions()` (`:96-225`) | Route hanya cek `iam.view` | **0 cek `iam.manage` & hierarki**, `$selectedRoleId` tidak `#[Locked]`; user dengan `iam.view` dapat menyinkronkan semua permission ke rolenya sendiri. | **Critical** |
| `IamUserOverrideManager::toggleDenyOverride()` (`:39-150`) | Route hanya cek `iam.view` | **0 cek `iam.manage`/`iam.overrides`**; user `iam.view` dapat `forceDelete()` deny override dirinya atau memblokir `ADMIN`. | **Critical** |
| `IamRoleDetail::updateRole()` (`:133-164`) & `IamAccessRequestDetail::approve()` (`:66-112`) | Meminta Sudo Mode | Hanya memverifikasi password aktor sendiri, **tidak memverifikasi apakah aktor adalah `SUPER-ADMIN` atau anti-self-approval**; non-SUPER-ADMIN dengan `iam.manage` bisa menaikkan role sendiri ke `level = 100`. | **Critical** |
| `POST /api/account/users` (`Api/UserController.php:183-184`) | `auth:sanctum` | `UserPolicy::createWithPayload()` mengembalikan objek `Response::deny()`, tetapi `abort_unless($ok, 403)` selalu `true` karena objek selalu *truthy*! | **Critical** |
| `WithSweetAlert::verifyPasswordAndCall()` (`:169-179`) | Diwarisi banyak Livewire | Memanggil `$this->{$method}(...$params)` tanpa allowlist dan tanpa cek visibilitas publik — memungkinkan pemanggilan method `protected`/`private` dengan sandi user sendiri. | **Critical** |
| `DELETE /api/notifications/delete/{notification}` (`:170-186`) | `auth:sanctum` | Hanya memeriksa kepemilikan jika `type === 'user'`; `USER` biasa bisa menghapus notifikasi global `all`/`role`/`system`. | **Critical** |
| `WithBulkAction::checkBulkActionAuthorization()` (`:205-210,357`) | Tombol bulk di UI | Fail-**OPEN** (`return auth()->check()`) bila tidak ada policy; melewati pengecekan per-record bila `count($ids) > 200`. | **High** |
| `IamPermissionList::saveCategory()`, `TableUserList::exportExcel()`, `IamRoleList::cloneRole()` | Route cek `iam.view` / menu | Kekurangan verifikasi `iam.manage`, `users.export`, dan batas hierarki role. | **High** |
| `/user/api-tokens` & `/waku/dashboard/*` | Tab API disembunyikan di `ProfileSettings` | Route Jetstream `/user/api-tokens` dan 37 route vendor `/waku/dashboard/*` terbuka untuk seluruh pengguna terautentikasi (`USER`). | **Medium–High** |
| Livewire persistent middleware | Route middleware di `GET` | `addPersistentMiddleware` = 0; mutasi `POST /livewire-*/update` tidak mengulang `menu.access` / `iam.permission` / `feature:*`. | **Medium** |

---

## 5. Dokumen Terkait
- [Core IAM Module](../modules/core-iam/README.md) & [IAM Permissions & Policies Matrix](../modules/core-iam/permissions.md)
- [Security Audit Findings](../security/audit-findings.md)
- [Security Recommendations](../security/recommendations.md)
