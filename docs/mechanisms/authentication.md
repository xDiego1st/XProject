# Authentication Mechanism

## 1. Tujuan & Ruang Lingkup
Dokumen ini membedah secara internal bagaimana mekanisme autentikasi **xProject** bekerja pada jalur Web (Fortify + Jetstream + Custom Guard), REST API (Sanctum PAT), pemulihan kata sandi berbasis OTP lintas kanal (Email & WhatsApp), autentikasi dua faktor (2FA), pengelolaan sesi, *rate limiting*, serta seluruh temuan celah aktual pada implementasinya.

**Referensi Implementasi Utama:**
- `app/Providers/FortifyServiceProvider.php`, `app/Providers/JetstreamServiceProvider.php`
- `app/Platform/Auth/{AuthenticateAttemptGuard,AuthFeatureService,AuthSettings,AuthSessionInvalidator,EnsureAuthFeatureEnabled,EnsureUserProfileIsComplete,LoginResponse,LogoutResponse,OtpChallengeService}.php`
- `app/Platform/Auth/Models/PasswordResetOtp.php`
- `app/Http/Controllers/Auth/OtpPasswordResetController.php`, `app/Http/Controllers/Api/AuthController.php`
- `app/Listeners/Security/{LogSuccessfulLogin,LogFailedLogin,LogLogout}.php`
- `routes/auth_otp.php`, `config/{auth,fortify,jetstream,sanctum,session,platform}.php`

---

## 2. Alur Autentikasi Web & OTP

```mermaid
sequenceDiagram
    participant U as Pengguna
    participant F as Fortify / RateLimiter
    participant G as AuthenticateAttemptGuard
    participant DB as DB (users / sessions / otps)
    participant L as Security Listeners & Audit

    U->>F: POST /login (email atau username + password)
    F->>F: throttle:login (5 req/menit per email|ip)
    F->>G: JetstreamServiceProvider -> attemptWeb()
    G->>DB: Lookup case-insensitive email OR username
    G->>G: isAccountEligible() (not deleted, status=1, not locked)
    alt Gagal / Ineligible
        G->>G: recordFailedAttempt() -> cache & set users.locked_until
        F->>L: Failed event -> LogFailedLogin (BUG: blockIp named params!)
        F-->>U: Generic failure message
    else Berhasil
        G->>DB: Clear failed cache & locked_until, update last_login_*
        opt single_session enabled
            G->>DB: Hapus baris lain di tabel sessions
        end
        F->>L: Login event -> LogSuccessfulLogin (STREAM_SECURITY)
        F->>U: LoginResponse -> /force-change-password atau /dashboard (safe intended URL)
    end
```

### Alur Reset Password OTP Lintas Kanal (`routes/auth_otp.php`)
```mermaid
flowchart TD
    REQ["POST /forgot-password/otp (throttle 10/min)"]
    GEN["OtpChallengeService::requestOtp() - CSPRNG 6-digit + bcrypt otp_hash"]
    CH{"Channel?"}
    MAIL["Email: OtpChallengeMail"]
    WA["WhatsApp: WAKU (auto-skip jika API key kosong)"]
    VER["POST /forgot-password/verify-otp (lockForUpdate, max 5 attempts)"]
    TOK["Issue 64-char single-use reset_token (SHA-256 hash, 15m TTL)"]
    RST["POST /forgot-password/reset-otp -> SecurityPolicyEnforcer -> AuthSessionInvalidator"]

    REQ --> GEN --> CH
    CH --> MAIL --> VER
    CH --> WA --> VER
    VER --> TOK --> RST
```

---

## 3. Rincian Mekanisme per Kapabilitas

| Kapabilitas | Implementasi Aktual & Traceability | Keterbatasan / Temuan Terverifikasi |
| :--- | :--- | :--- |
| **Web Login** | `JetstreamServiceProvider.php:35-42` mengikat `Fortify::authenticateUsing()` ke `AuthenticateAttemptGuard::attemptWeb()`. Mendukung login dengan email (case-insensitive) atau `username`. `LoginResponse.php:21-72` mengalihkan `must_change_password = true` ke `/force-change-password` dan membuang `url.intended` yang lintas-host/API. | **Side-channel timing** (`AuthenticateAttemptGuard.php:71-74`): `Hash::check()` tidak dijalankan bila user tidak ditemukan. |
| **API Login & Logout** | `POST /api/login` (`Api/AuthController.php:27-60`) memakai `attemptApi()` dan menerbitkan Sanctum PAT (`createToken('api')`). `POST /api/logout` menghapus `currentAccessToken()`. | **Celah:** `config/sanctum.php:52` `'expiration' => null` (token tak pernah kedaluwarsa), tidak ada `throttle:login`, tidak memeriksa 2FA, tidak memblokir `must_change_password` pada request lanjutan, dan membaca `env('TOKEN_EXPIRES_IN')` langsung (`:58`). |
| **Web Logout** | `LogoutResponse.php:14-25` menghapus `url.intended`, menginvalidasi sesi, meregenerasi CSRF, redirect ke `/login`. `LogLogout` menghapus Redis `active_sessions:user:{id}` & mencatat audit. | Di produksi dengan strict CSP, tombol logout pada `partials/header.blade.php:233` & `sidebar.blade.php:405` memakai `onclick="..."` inline yang diblokir CSP! |
| **Registration** | **Nonaktif secara default** (`AUTH_REGISTRATION_ENABLED=false`). Dikontrol dinamis lewat `IamSetting` -> `AuthFeatureService::syncFortifyFeatures()` + middleware `EnsureAuthFeatureEnabled:registration` + `CreateNewUser::create()` (`abort(404)`). Memberikan role default `AuthSettings::defaultRegistrationRole()` (`USER`). | `Api/AuthController::register()` masih ada di kode (`:187-245`) namun tidak memiliki route. |
| **Password Reset (Email Link & OTP)** | Fortify `Features::resetPasswords()` (60m TTL, `ResetUserPassword` memakai `SecurityPolicyEnforcer` & `AuthSessionInvalidator`). Jalur OTP (`OtpChallengeService`) memakai 6-digit `random_int`, bcrypt hash, `lockForUpdate()`, max 5 percobaan, resend max 3 (cooldown 60s), dan token reset 64-char SHA-256 (15m TTL). | **High [H-2] Account Enumeration Oracle** (`OtpChallengeService.php:210-252`): `verifyOtp()` membedakan status `invalid_or_expired` (challenge sintetis) vs `invalid_otp` (*"Sisa percobaan: 4 kali"*, akun asli). |
| **Email Verification** | **Nonaktif secara default** (`AUTH_EMAIL_VERIFICATION_REQUIRED=false`). Ditegakkan dinamis di `EnsureUserProfileIsComplete.php:53-66`. | **High [H-1]:** `App\Models\User` **tidak mengimplementasikan `MustVerifyEmail`**, sehingga middleware `'verified'` Laravel menjadi no-op dan ubah email tidak mereset `email_verified_at`. |
| **2FA (TOTP)** | Fortify TOTP aktif (`confirm: true`, `confirmPassword: true`), `User` memakai `TwoFactorAuthenticatable`, rate limiter `two-factor` 5/menit. | Kebijakan IAM `require_2fa` dan `mandatory_2fa_roles` tidak memiliki penegakan runtime di login/middleware (`H-5`). |
| **Remember Me & Session** | Session driver `database` (`sessions`), lifetime 120m, `encrypt: true`, `http_only: true`, `same_site: 'lax'`. `Authenticate::authenticate()` memanggil `terminateIfIneligible()` tiap request terproteksi. `AuthSessionInvalidator` memutar `remember_token`, menghapus `sessions` DB, dan mencabut PAT Sanctum. | `config/session.php:171` `'secure' => env('SESSION_SECURE_COOKIE')` default `null`. `AuthSessionInvalidator` hanya menghapus tabel `sessions` (tidak membersihkan Redis/file session driver). `remember_me_days` tidak ditegakkan. |
| **Throttling & Account Lockout** | Fortify `login` 5/menit per `email|ip`. `AuthenticateAttemptGuard::recordFailedAttempt()` mengunci `users.locked_until` setelah `max_login_attempts` (default 5 selama 15m). | **High [H-3]:** `LogFailedLogin.php:77-82` memanggil `FirewallService::blockIp(ip: ..., expiresAt: ...)` dengan nama parameter salah (`$ipAddress`, `$blockedUntil`) yang ditelan `catch (\Throwable)` — auto-block IP tidak pernah berjalan! |
| **Captcha** | `anhskohbo/no-captcha` terpasang di `composer.json:12`, **0 penggunaan** di seluruh aplikasi. | Tidak diimplementasikan (unused dependency). |
| **Forced Password Change** | `GET/POST /force-change-password` (`OtpPasswordResetController`) ditegakkan oleh `EnsureUserProfileIsComplete` (`ensure.has.set.profile`). | **High [H-1]:** Middleware `ensure.has.set.profile` **tidak dipasang** pada `/system/*`, `/media/*`, `/form/s/*`, `/scheduler-tasks/*`, dan `/api/*` sehingga pengguna dapat melewati kewajiban ganti password. |

---

## 4. Rekomendasi Prioritas
1. Tambahkan `implements MustVerifyEmail` pada `App\Models\User` dan pasang `ensure.has.set.profile` pada seluruh grup rute terautentikasi termasuk `/system/*`.
2. Perbaiki parameter `FirewallService::blockIp()` pada `LogFailedLogin.php:77-82` serta samakan respons gagal pada `OtpChallengeService::verifyOtp()` untuk menutup oracle enumerasi.
3. Terapkan `throttle:login`, masa berlaku token (`sanctum.expiration`), dan pemeriksaan `must_change_password` / 2FA pada `POST /api/login`.
4. Pindahkan `UserActivity` dari global middleware (`bootstrap/app.php:63`) ke dalam grup `web` setelah `StartSession`.

---

## 5. Dokumen Terkait
- [Authorization Mechanism](authorization.md)
- [User Lifecycle](user-lifecycle.md)
- [Core Auth & Users Module](../modules/core-auth-and-users/README.md)
- [Security Audit Findings](../security/audit-findings.md)
