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
| **Livewire Components** | `app/Livewire/Data/TableUserList.php`, `app/Livewire/Modals/UserFormModal.php`, `app/Livewire/Page/System/User/PageUserDetail.php`, `app/Livewire/Page/Login/ProfileSettings.php`, `app/Livewire/Login/PageSetProfile.php`, `app/Livewire/System/DeviceManagement/DeviceList.php` *(Orphan: `app/Livewire/Page/Login/PageUserList.php`)* |
| **Models & Policy** | `app/Models/User.php` (609L), `app/Models/System/Session.php`, `app/Policies/UserPolicy.php` |
| **Routes** | `routes/auth_otp.php`, `routes/web.php:85-129`, `routes/api.php:14,31-35,55-64`, vendor Fortify & Jetstream *(Unused: `routes/jetstream.php`)* |
| **Tables** | `users`, `password_reset_tokens`, `password_reset_otps`, `sessions` (`database/migrations/0001_01_01_000000_create_core_framework_and_users_table.php`) |

---

## 3. Fitur Utama & Status Aktual

1. **Web Login & Logout (Fortify + `AuthenticateAttemptGuard`)** — **Implemented** (login email/username, anti-enumerasi dasar, Remember Me, single-session DB-only, safe intended URL).
2. **OTP Password Reset (Email & WhatsApp)** — **Partially Implemented** (atomic `lockForUpdate()`, bcrypt OTP, 64-char SHA-256 reset token; terdapat oracle enumerasi akun pada `verifyOtp()`).
3. **Dynamic Registration & Email Verification** — **Partially Implemented** (nonaktif default via `config/platform.php`; `User` belum `implements MustVerifyEmail`).
4. **Two-Factor Authentication (TOTP)** — **Implemented** untuk penggunaan mandiri (QR + recovery codes + password confirm); belum menegakkan kebijakan wajib global/per-role (`require_2fa`).
5. **Profile Settings & Security Score (`/account/profile`)** — **Implemented** (GD fail-closed foto profil via `SecureProfilePhoto`, manajemen sesi pribadi; catatan: `/user/api-tokens` masih dapat diakses langsung oleh `USER`).
6. **Admin User Management (`/data/user/{role}/list`, `/system/users/detail/{id}`)** — **Partially Implemented** (CRUD modal, ubah role dengan Sudo Mode, reset sandi/2FA, force logout, trash & bulk action; **tidak ada tombol UI untuk suspend/aktifkan `status_account`**; `export()` crash karena import `UsersExport` non-eksis; `exportExcel()` tanpa authz).
7. **REST API User & Role Management (`/api/account/*`)** — **Broken** (crash SQL pada kolom legacy `nik`/`no_wa`/`kelurahan`/`kecamatan`/`rt`/`rw`, `scopeForActor` tidak ada, bug truthiness `Response::deny()` di `store()`, IDOR bocor `UserResource` saat otorisasi gagal di batch delete/restore/forceDelete).

---

## 4. Temuan Teknis Penting Modul Ini
- **`App\Models\User` sebagai God Model (609 baris):** mencampur autentikasi, caching RBAC, pengunduhan HTTP foto profil, re-encoding GD, notifikasi, WhatsApp, dan handler bulk action.
- **N+1 pada `User::highestRoleLevel()` (`User.php:490-504`):** selalu menjalankan query `$this->roles()->max('level')` meskipun relasi `roles` sudah di-eager-load, dan dipanggil di `Gate::before()`.
- **`TableUserList` Bugs:** `App\Exports\UsersExport` tidak ada (`:5,474`), missing `return;` saat `decrypt()` gagal (`:491-496,509-514`), serta permission check typo `'user.view'` (`:467`).
- **Missing `iamScopes()` pada `User`:** menyebabkan `UnifiedAuditLogger::resolveActor():279` selalu mencatat `actor_scope_type/id = null`.

---

## 5. Dokumen Terkait
- [Authentication Mechanism](../../mechanisms/authentication.md)
- [User Lifecycle Mechanism](../../mechanisms/user-lifecycle.md)
- [API Endpoints Catalog](../../api/endpoints.md)
- [Security Audit Findings](../../security/audit-findings.md)
