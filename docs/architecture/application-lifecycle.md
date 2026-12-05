# Application Lifecycle & Entry Points

## 1. Tujuan & Ruang Lingkup
Dokumen ini memetakan seluruh *entry points* **xProject** (HTTP Web, REST API, Console/Artisan, Scheduled Tasks, Queue Workers, Event/Listeners, Broadcasting, dan Frontend Vite/Livewire) serta menjelaskan alur eksekusi dari bootstrap aplikasi hingga business logic berdasarkan `bootstrap/app.php`, `bootstrap/providers.php`, dan seluruh 7 file `routes/*.php`.

---

## 2. Bootstrap & Urutan Service Providers

### 2.1 Application Bootstrap (`bootstrap/app.php`)
Menggunakan konfigurasi native Laravel 13 `Application::configure()`:
- **Routing (`bootstrap/app.php:31-37`)**: memuat `routes/web.php`, `routes/api.php`, `routes/console.php`, `health: '/up'` (ditimpa oleh `routes/web.php:252`), dan `routes/channels.php` via `withBroadcasting()`.
- **Trusted Proxies & Hosts (`:39-51`)**:
  - `trustProxies(at: '*')` (menerima header `X_FORWARDED_*` dari seluruh IP — lihat [Security Audit Findings](../security/audit-findings.md)).
  - `trustHosts(at: fn => ['.*\.test', 'localhost', '127.0.0.1'], subdomains: true)` (di Laravel 13, `subdomains: true` tetap menambahkan `APP_URL` dan seluruh subdomainnya, tetapi regex tak berjangkar `.*\.test` ikut dipercaya di produksi).
- **Cookie Encryption Exceptions (`:66-70`)**: mengecualikan `trezo_theme`, `dashlite_theme`, dan `app_theme` agar skrip anti-FOUC sisi client dapat membaca tema sebelum render.

### 2.2 Urutan Registrasi Service Providers (`bootstrap/providers.php:10-16`)
1. **`App\Providers\AppServiceProvider`**: singleton `StatusRegistry`, registrasi kondisional `TelescopeServiceProvider`, suppressor warning `utime()` Blade, rate limiter `api` (`120/min`, namun `Limit::none()` di `local`/console), `FormAnswerObserver` (no-op), HTTPS force di `production`, sharing `$currentRoute` ke semua view, serta listener `ScheduledTaskFinished/Failed`, `JobQueueing/TimedOut/Failed`, `Registered`, `Login`, `Failed`, `Logout`.
2. **`App\Providers\PlatformCoreServiceProvider`**: mengikat 10 singleton inti (`RegisteredFileManifestRegistry`, `SidebarCounterRegistry`, `DashboardWidgetRegistry`, `CustomFieldTypeRegistry`, `FeatureFlagService`, `UnifiedAuthorizationService`, `IamSimulatorService`, `SudoModeService`, `FileScannerContract -> DefaultFileScanner`, `CloudStorageManager`), mendaftarkan Blade directives (`@nonce`, `@cspNonce`, CSP-safe `@entangle`, `@feature`), 17 Policy inti, `Gate::before` bypass `SUPER-ADMIN`, `Gate::define('page.access')`, 3 driver Storage (`platform-local/s3/gdrive`), dan 3 core file manifests.
3. **`App\Providers\PlatformExtensionsServiceProvider`**: memuat migrasi `database/migrations/extensions/{$key}` untuk setiap ekstensi yang aktif di `config/platform.php`, menggabungkan `permissions()` & `sidebarItems()`, mendaftarkan file manifests ekstensi, lalu menjalankan `$extension->boot()` (yang mendaftarkan 6 Policy ekstensi & layanan ekstensi).
4. **`App\Providers\FortifyServiceProvider`**: mengikat `LoginResponse` & `LogoutResponse`, menyinkronkan fitur dinamis (`AuthFeatureService::syncFortifyFeatures()`), mendaftarkan 4 aksi Fortify & 7 view auth, rate limiter `login` (`5/min`) & `two-factor` (`5/min`), serta memuat `routes/auth_otp.php`.
5. **`App\Providers\JetstreamServiceProvider`**: mengonfigurasi permissions Sanctum API token (`create/read/update/delete`), `DeleteUser`, `Fortify::authenticateUsing(AuthenticateAttemptGuard::attemptWeb)`, dan `View::composer('*', $user)`. *(Catatan: `Jetstream::ignoreRoutes()` tidak dipanggil sehingga rute vendor Jetstream otomatis dimuat dan `routes/jetstream.php` yang terpublikasi menjadi tidak terpakai.)*
6. **`App\Providers\TelescopeServiceProvider`** *(kondisional via `AppServiceProvider:44-46`)*: redaksi 11 parameter sensitif & 5 header, gate `viewTelescope` untuk `SUPER-ADMIN` atau `system.diagnostics.telescope`.

---

## 3. Alur Request HTTP (Web & API)

```mermaid
sequenceDiagram
    participant C as Client (Browser / API)
    participant G as Global Middleware
    participant R as Route Group Middleware
    participant P as Controller / Livewire
    participant S as Service / Policy / IAM
    participant D as DB / Cache / Queue

    C->>G: HTTP Request
    Note over G: 1. CorrelationContextMiddleware (X-Correlation-ID) - 2. TrustProxies & TrustHosts - 3. PreventRequestsDuringMaintenance & TrimStrings - 4. SecurityHeaders (CSP Nonce + HSTS + Headers) - 5. CheckIpBlacklist (Firewall / Honeypot) - 6. UserActivity (BUG: runs before StartSession!)
    G->>R: Enter Web or API Stack
    alt Web Request
        Note over R: StartSession -> VerifyCsrfToken -> AsyncVisitorTracker - -> auth -> AuthenticateSession -> verified - -> [ensure.has.set.profile] -> [menu.access] -> [iam.permission] -> [feature:*]
    else API Request
        Note over R: statefulApi -> throttleApi(api) -> InjectApiMeta - -> [auth:sanctum | check.token] -> [feature:*]
    end
    R->>P: Dispatch Controller or Livewire Action
    P->>S: Policy / UnifiedAuthorizationService / SudoMode
    S->>D: Eloquent / Query / Cache / Dispatch TrackedJob
    D-->>P: Result
    P-->>C: Blade/Livewire Response or JSON Envelope + X-Correlation-ID
```

### Temuan Kritis pada Middleware Stack
- **`UserActivity` salah posisi (`bootstrap/app.php:60-64`)**: didaftarkan pada global middleware (berjalan sebelum `StartSession` di grup `web`), sehingga `Auth::user()` bernilai `null` untuk request web berbasis sesi; pelacakan `last_seen` dan terminasi sesi oleh `UserActivity` menjadi tidak aktif di jalur web.
- **Ketiadaan `ensure.has.set.profile` pada `/system/*` (`routes/web.php:136-231`)**: pengguna dengan `must_change_password = true` dapat mengakses `/system/*` tanpa dialihkan ke `/force-change-password`.
- **Livewire tidak mendaftarkan *persistent middleware*** (`addPersistentMiddleware` = 0 temuan): `menu.access`, `iam.permission`, dan `feature:*` hanya melindungi request `GET` awal, tidak otomatis berjalan ulang pada `POST /livewire-*/update` sehingga komponen Livewire wajib melakukan otorisasi eksplisit pada setiap method mutasi.

---

## 4. Peta Seluruh Entry Points (213 Route Aktif + CLI + Queue + Frontend)

### 4.1 Distribusi 213 Route Aktif (`php artisan route:list`)
| Kategori Route | Jumlah | Sumber Utama | Proteksi Utama |
| :--- | :---: | :--- | :--- |
| **Web Aplikasi & Profil (`app/other`)** | 28 | `routes/web.php` | Campuran public (`/`, `/blocked`, `/s/{code}`, `/up*`, `/{slug}/summary` [broken]) & `auth` |
| **Web Auth, Fortify, OTP, Jetstream** | 36 | `routes/auth_otp.php`, vendor Fortify & Jetstream | `guest:web` / `auth:web`, `throttle:login`, `EnsureAuthFeatureEnabled` |
| **Web System Administration (`/system/*`)** | 39 | `routes/web.php:136-231` | `auth`, `AuthenticateSession`, `verified`, `menu.access`, `feature:module.*` |
| **Web IAM Center (`/system/iam/*`)** | 14 | `routes/web.php:182-198` | Tambahan `iam.permission` (default hanya memeriksa `iam.view`!) |
| **REST API Aplikasi (`/api/*`)** | 35 | `routes/api.php` | Public (4), `check.token` (2, no throttle), `auth:sanctum` (28), fallback (1) |
| **Vendor `xdiego1st/wa-integration` (`/waku/*`)** | **38** | Vendor `WaIntegration\Laravel` | `POST waku/api/webhook` (`api`) + 37 rute `/waku/dashboard/*` hanya `['web', 'auth']` (**tanpa IAM!**) |
| **Vendor `xdiego1st/laravel-mapku` (`/api/mapping/*`)** | **3** | Vendor `Laragiser\Mapping` | **Middleware kosong `[]`** (tanpa auth & tanpa throttle!) |
| **Framework & Dev Infra** | 20 | Livewire, Sanctum, Broadcasting, Telescope, Debugbar, Ignition | Masing-masing internal framework |
| **TOTAL** | **213** | — | — |

### 4.2 Console Commands & Scheduled Tasks
- **15 Artisan Commands** di `app/Console/Commands/` (lihat [Queue & Jobs](../mechanisms/queue-jobs.md) & [Scheduling](../operations/scheduling.md)).
- **10 Scheduled Tasks** aktif di `routes/console.php` (`scheduler-tasks:reconcile`, `model:prune`, `sanctum:prune-expired`, `telescope:prune`, `notifications:clean`, `audit:archive`, `backup:run`, `backup:clean`, `db:monitor-snapshot`, `campaigns:dispatch`).

### 4.3 Queue Workers & Event-Driven Flow
- **9 Antrean Prioritas** (`QueueRegistryService::PRIORITY_DEFAULTS`): `critical`, `otp`, `notifications`, `exports`, `imports`, `bulk`, `backups`, `audit`, `default`.
- **Event & Listeners (`AppServiceProvider.php:97-139`)**:
  - `Illuminate\Auth\Events\{Login,Failed,Logout}` -> `app/Listeners/Security/{LogSuccessfulLogin,LogFailedLogin,LogLogout}.php`
  - `App\Events\Backup\BackupCompleted` -> `TriggerCloudUploadListener`
  - `Spatie\Backup\Events\BackupHasFailed` -> `NotifySuperAdminsOnBackupFailedListener`
  - `Illuminate\Queue\Events\{JobQueueing,JobTimedOut,JobFailed}` -> `SchedulerTaskQueueListener`
  - `Illuminate\Console\Events\{ScheduledTaskFinished,ScheduledTaskFailed}` -> pencatatan otomatis ke `scheduled_task_logs`

### 4.4 Frontend Entry Points (`vite.config.js:7-13`)
5 entry points dikompilasi ke `public/build/manifest.json`:
1. `resources/css/app.css` (194 KB) — Tailwind v3 + 10 komponen CSS + 4 skin (`blue`, `emerald`, `indigo`, `slate`).
2. `resources/css/vendor.css` (1,7 MB) — 22 file CSS vendor (DashLite + Trezo + custom + 6 icon font).
3. `resources/css/auth.css` (14 KB) — auth card minimalis dual-theme.
4. `resources/js/app.js` (192 KB) — registrasi 25 modul JS/Alpine, `globalAppScope()`, `$safeEntangle`, `themeToggle`, `bootstrap.js` (`Echo`/`Reverb`).
5. `resources/js/modules/auth/auth-ui.js` (3,1 KB) — flow interaktif auth & OTP.

---

## 5. Dokumen Terkait
- [System Architecture](system-architecture.md)
- [Authentication Mechanism](../mechanisms/authentication.md)
- [Queue & Background Jobs](../mechanisms/queue-jobs.md)
- [API Endpoints Catalog](../api/endpoints.md)
