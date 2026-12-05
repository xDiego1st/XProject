# Core Module — Auth, Profile, Devices & User Management

## 1. Tujuan Bisnis & Ruang Lingkup
Modul inti ini bertanggung jawab atas seluruh autentikasi pengguna (Web, REST API, OTP, 2FA), pengaturan profil & sesi aktif pribadi, serta pengelolaan penuh akun pengguna (CRUD, pergantian role, reset sandi/2FA, soft-delete/restore/force-delete, bulk actions, dan ekspor).

---

## 2. Komponen & Traceability Kode

| Lapisan | File Implementasi Aktual |
| :--- | :--- |
| **Platform Auth Core** | `app/Platform/Auth/{AuthenticateAttemptGuard,AuthFeatureService,AuthSettings,AuthSessionInvalidator,EnsureAuthFeatureEnabled,EnsureUserProfileIsComplete,LoginResponse,LogoutResponse,OtpChallengeService}.php`, `app/Platform/Auth/Models/PasswordResetOtp.php`, `app/Platform/Auth/Support/HtmlNoticeSanitizer.php` |
| **Providers & Actions** | `app/Providers/{FortifyServiceProvider,JetstreamServiceProvider}.php`, `app/Actions/Fortify/{CreateNewUser,UpdateUserProfileInformation,UpdateUserPassword,ResetUserPassword}.php`, `app/Actions/Jetstream/DeleteUser.php` |
| **Controllers** | `app/Http/Controllers/Auth/OtpPasswordResetController.php`, `app/Http/Controllers/Api/{AuthController,UserController,RoleController}.php` |
| **Livewire Components** | `app/Livewire/Data/TableUserList.php`, `app/Livewire/Modals/UserFormModal.php`, `app/Livewire/Page/System/User/PageUserDetail.php`, `app/Livewire/Page/Login/ProfileSettings.php`, `app/Livewire/Login/PageSetProfile.php`, `app/Livewire/System/DeviceManagement/DeviceList.php` *(orphan `PageUserList` dihapus pada Stage 1)* |
| **Models & Policy** | `app/Models/User.php` (609L), `app/Models/System/Session.php`, `app/Policies/UserPolicy.php` |
| **Routes** | `routes/auth_otp.php`, `routes/web.php:85-129`, `routes/api.php:14,31-35,55-64`, vendor Fortify & Jetstream *(Unused: `routes/jetstream.php`)* |
| **Tables** | `users`, `password_reset_tokens`, `password_reset_otps`, `password_histories`, `sessions` (`database/migrations/0001_01_01_000000_create_core_framework_and_users_table.php`, `2026_12_05_000001_add_password_policy_tracking_tables.php`) |

---

## 3. Fitur Utama & Status Aktual (Pasca Stage 1)

1. **Web Login & Logout (Fortify + `AuthenticateAttemptGuard`)** — **Implemented** (login email/username, anti-enumerasi, Remember Me dinamis via `SecurityPolicyEnforcer`, single-session DB-only, safe intended URL, auto-block IP `LogFailedLogin` & login alert notification aktif di Stage 1).
2. **OTP Password Reset (Email & WhatsApp)** — **Implemented** (atomic `lockForUpdate()`, bcrypt OTP, 64-char SHA-256 reset token; oracle enumerasi pada `verifyOtp()` ditutup di Stage 1).
3. **Dynamic Registration & Email Verification** — **Implemented** (nonaktif default via `config/platform.php`; `User implements MustVerifyEmail` + `EnsureEmailIsVerifiedIfRequired` aktif sejak Stage 1).
4. **Two-Factor Authentication (TOTP)** — **Implemented** (self-service QR + recovery codes + password confirm; penegakan wajib global `require_2fa` & per-role `mandatory_2fa_roles` aktif di Stage 1).
5. **Profile Settings & Security Score (`/account/profile`)** — **Implemented** (GD fail-closed foto profil via `SecureProfilePhoto`, manajemen sesi pribadi; `/user/api-tokens` kini terkunci oleh `PersonalAccessTokenPolicy` di Stage 1).
6. **Admin User Management (`/data/user/{role}/list`, `/system/users/detail/{id}`)** — **Partially Implemented** (CRUD modal, ubah role dengan Sudo Mode, reset sandi/2FA, force logout, trash & bulk action; `TableUserList::export()`, authz `exportExcel()`, `UserFormModal` password policy & session revocation telah diperbaiki di Stage 1; tombol UI suspend `status_account` dijadwalkan di Stage 3).
7. **REST API User & Role Management (`/api/account/*`)** — **Implemented** (diperbaiki penuh di Stage 1: query kolom aktual tanpa kolom legacy, perbaikan `Response::deny()` truthiness di `store()`, penghapusan bocoran `UserResource` saat otorisasi gagal di batch delete/restore/forceDelete, penghapusan endpoint leak `/api/{slug}/notifikasi`, dan teruji oleh `tests/Feature/Api/Stage1RestApiHardeningTest.php`).

---

## 4. Temuan Teknis Lanjutan (Stage 2–3)
- **`App\Models\User` sebagai God Model (~600+ baris):** mencampur autentikasi, caching RBAC, pengunduhan HTTP foto profil, re-encoding GD, notifikasi, WhatsApp, dan handler bulk action (kandidat dekomposisi Stage 2).
- **N+1 pada `User::highestRoleLevel()`:** selalu menjalankan query `$this->roles()->max('level')` meskipun relasi `roles` sudah di-eager-load, dan dipanggil di `Gate::before()`.
- **Missing `iamScopes()` pada `User`:** menyebabkan `UnifiedAuditLogger::resolveActor()` mencatat `actor_scope_type/id = null` (dijadwalkan di Stage 3 bersama aktivasi `HasDataScope`).
- **Diselesaikan di Stage 1:** bug `TableUserList` (`UsersExport` -> `UserExport`, `return;` pada `decrypt()`, permission `user.view`), password policy & session revocation di `PageSetProfile`/`UserFormModal`/`Api\UserController`, serta isolasi media `User` ke disk `'private'`.

---

## 5. Dokumen Terkait
- [Authentication Mechanism](../../mechanisms/authentication.md)
- [User Lifecycle Mechanism](../../mechanisms/user-lifecycle.md)
- [API Endpoints Catalog](../../api/endpoints.md)
- [Security Audit Findings](../../security/audit-findings.md)
