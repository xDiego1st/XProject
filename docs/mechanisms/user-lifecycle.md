# User Lifecycle Mechanism

> [!NOTE]
> **Pembaruan Pasca Stage 1–5 & Campaign M3/M5/M7 (5 Desember 2026):** Tombol Web UI suspend/activate `status_account` (`TableUserList` & `PageUserDetail` via `UserPolicy::toggleStatus`), penegakan `SecurityPolicyEnforcer` & `AuthSessionInvalidator` di seluruh jalur ubah sandi (`PageSetProfile`, `UserFormModal`, `Api/UserController`), `AuthenticateAttemptGuard` constant-time dummy `Hash::check()` (`SEC-L04`), registrasi `MediaObserver`, serta pencabutan penuh sesi/PAT/remember_token di `IamSecuritySetting::revokeAllSessions()` telah selesai. `IamAccessRequestDetail` telah dihapus (*retired*) dari codebase.

## 1. Tujuan & Ruang Lingkup
Dokumen ini memetakan seluruh siklus hidup akun pengguna (`App\Models\User`) pada **xProject**: pembuatan akun, aktivasi, penguncian brute-force, suspensi/deaktivasi, penetapan role & permission override, manajemen kata sandi, penghapusan lunak (*soft delete*), pemulihan (*restore*), penghapusan permanen (*force delete*), dan pencabutan sesi/perangkat.

**Referensi Implementasi Utama:**
- `app/Models/User.php` (609 baris), `app/Policies/UserPolicy.php`
- `app/Livewire/Data/TableUserList.php`, `app/Livewire/Modals/UserFormModal.php`, `app/Livewire/Page/System/User/PageUserDetail.php`, `app/Livewire/Page/Login/ProfileSettings.php`, `app/Livewire/Login/PageSetProfile.php`
- `app/Http/Controllers/Api/UserController.php`, `app/Actions/Fortify/{CreateNewUser,UpdateUserProfileInformation,UpdateUserPassword,ResetUserPassword}.php`, `app/Actions/Jetstream/DeleteUser.php`
- `app/Platform/Auth/{AuthenticateAttemptGuard,AuthSessionInvalidator,EnsureUserProfileIsComplete}.php`

---

## 2. Diagram State Siklus Hidup Pengguna

```mermaid
stateDiagram-v2
    [*] --> Active : Admin Create / Self-Register (disabled by default) / UserImportAdapter
    Active --> ForcePasswordChange : must_change_password = true (Admin Reset / Policy)
    ForcePasswordChange --> Active : POST /force-change-password
    Active --> BruteForceLocked : >= max_login_attempts (sets locked_until)
    BruteForceLocked --> Active : locked_until lewat atau SecurityCenter unlockAccount()
    Active --> Suspended : status_account != 1 (Web UI toggle-status / API / Import)
    Suspended --> Active : status_account = 1
    Active --> SoftDeleted : User::delete() (sets deleted_at)
    Suspended --> SoftDeleted : User::delete()
    SoftDeleted --> Active : User::restore()
    SoftDeleted --> PermanentlyDeleted : User::forceDelete() (detach roles & perms)
    PermanentlyDeleted --> [*]
```

---

## 3. Rincian Alur Setiap Tahap

### 3.1 Pembuatan Akun (*User Creation*)
- **Admin Web UI:** `TableUserList::openUserModal()` -> `UserFormModal` memeriksa `UserPolicy::create()` + `createWithPayload()` + `assignableRolesMap()` (dengan Sudo Mode bila membuat `SUPER-ADMIN`). *Celah:* validasi password pada `UserFormModal.php:74` masih hardcoded `min:8` (melewati `SecurityPolicyEnforcer`).
- **Hook Default Role (`User.php:85-93`):** setiap pembuatan `User` tanpa role otomatis diberi role `USER`.
- **Self-Registration:** `CreateNewUser` (nonaktif default `AUTH_REGISTRATION_ENABLED=false`), menetapkan `status_account = 1` dan role `AuthSettings::defaultRegistrationRole()`.
- **Bulk Import:** `UserImportAdapter` (`app/Extensions/ImportExport/Adapters/UserImportAdapter.php`).
- **REST API:** `POST /api/account/users` (`Api/UserController::store`) — saat ini **rusak & rentan** (validasi kolom non-eksis `no_wa`/`nik` + bug truthiness `Response::deny()` pada `createWithPayload`).

### 3.2 Aktivasi, Penguncian & Suspensi
- **`status_account` (`1` = aktif, selain `1` = nonaktif/suspended):** dicek saat login (`AuthenticateAttemptGuard::isAccountEligible:52-55`), setiap request terproteksi (`Authenticate:26`), dan otorisasi channel WebSocket (`routes/channels.php:17,21`).
- **Kesenjangan UI Terverifikasi:** **Tidak tersedia tombol/kontrol di Web UI** (`TableUserList`, `PageUserDetail`, `UserFormModal`) untuk mensuspend atau mengaktifkan kembali `status_account` user! Perubahan status hanya ada di `POST /api/account/users/{id}/toggle-status` (rusak bagi non-SUPER-ADMIN karena method `UserPolicy::toggleStatus` tidak ada) dan `UserImportAdapter`.
- **Brute-Force Lock (`locked_until`):** diset otomatis oleh `AuthenticateAttemptGuard::recordFailedAttempt()` (`:187-191`) dan dibuka oleh admin melalui `SecurityCenter` tab `locked_accounts` -> `SecurityCenterService::unlockAccount()` (memerlukan `security.center.manage` atau `SUPER-ADMIN`, mencatat audit `account.unlocked`).

### 3.3 Penetapan Role & Permission
- Aplikasi menerapkan **single-role model** via `syncRoles([$newRole])` pada `TableUserList::saveChangeRole` (`SUPER-ADMIN` + Sudo Mode + `UserPolicy::changeRole` + anti-self-demotion, menggunakan Select2 `#selectNewRole` di modal sejak M7) dan `UserFormModal`. *(Komponen legacy `IamAccessRequestDetail` telah dihapus dari codebase.)*
- `User::syncRoles()` / `assignRole()` / `removeRole()` (`User.php:135-157`) otomatis menginvalidasi cache `UnifiedAuthorizationService`.
- Penambahan/pencabutan izin per pengguna dilakukan melalui `IamUserOverride` (UI `IamUserOverrideManager` saat ini hanya mengelola efek `deny`).

### 3.4 Manajemen Kata Sandi
- **Mandiri (Fortify & Forced Reset):** `UpdateUserPassword` dan `OtpPasswordResetController::updateForcedPassword` menerapkan `SecurityPolicyEnforcer::passwordValidationRules()` dan memanggil `AuthSessionInvalidator::invalidateOnCredentialChange()`.
- **Reset oleh Admin (`TableUserList::resetPassword` & `PageUserDetail::resetPassword`):** memanggil `User::resetPasswordSecurely()` (`User.php:519-538`) yang menghasilkan sandi acak 16 karakter (`Str::password(16)`), menyetel `must_change_password = true`, menghapus `remember_token`, `sessions`, dan PAT Sanctum. *(Catatan operasional: kata sandi sementara tidak ditampilkan atau dikirimkan ke user, sehingga user wajib menggunakan alur Lupa Kata Sandi / OTP.)*
- **Jalur Tidak Konsisten:** `PageSetProfile::submit` (`:78,86,232-246`), `UserFormModal` (`:74,293,345`), dan `Api/UserController::changePassword` (`:693-694`) melewati `SecurityPolicyEnforcer` dan tidak mencabut sesi/token aktif.

### 3.5 Penghapusan Akun (*Soft Delete*, *Restore*, *Force Delete*) & Sesi
- `User` menggunakan `SoftDeletes`. `UserPolicy::{delete,forceDelete}` melarang penghapusan akun sendiri maupun penghapusan `SUPER-ADMIN` oleh non-SUPER-ADMIN. Saat `forceDeleting`, `User::booted()` (`:95-98`) melepaskan relasi roles & permissions.
- **Celah Integritas & Keamanan:**
  1. Soft-delete user **tidak proaktif memanggil `AuthSessionInvalidator::invalidateAllForUser()`** (bergantung pada request berikutnya di `Authenticate::terminateIfIneligible`).
  2. `MediaObserver` **tidak terdaftar** di provider mana pun, sehingga soft-delete `User` membiarkan baris `media` tetap aktif.
  3. `users` memiliki `UNIQUE(username)` dan `UNIQUE(email)` non-parsial bersama `SoftDeletes`, sehingga username/email akun yang di-soft-delete tidak dapat digunakan ulang.
  4. `DeleteUser` (self-deletion Jetstream) dinonaktifkan di `config/jetstream.php:65`.
  5. Pencabutan sesi darurat `IamSecuritySetting::revokeAllSessions()` hanya menghapus baris tabel `sessions`, tidak menghapus PAT Sanctum maupun `remember_token`.

---

## 4. Dokumen Terkait
- [Authentication Mechanism](authentication.md)
- [Authorization Mechanism](authorization.md)
- [Core Auth & Users Module](../modules/core-auth-and-users/README.md)
- [Data Integrity Audit](../database/data-integrity.md)
