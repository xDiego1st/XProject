# Current State & Architecture Maturity Assessment (Phase 11)

## 1. Metodologi Penilaian
Tingkat kematangan **xProject (`ProjectStarter v2.1`)** dievaluasi pada **20 aspek arsitektur dan rekayasa** berbasis bukti langsung dari source code, konfigurasi, migrasi, test suite, dan audit keamanan/performa — bukan semata keberadaan fitur.

| Skor | Makna |
| :---: | :--- |
| **0** | Not Present |
| **1** | Initial / Ad Hoc |
| **2** | Partially Structured |
| **3** | Defined |
| **4** | Well Established |
| **5** | Mature / Optimized |

---

## 2. Ringkasan Skor Kematangan (Baseline Audit: **2.75 / 5.00** -> Stage 1: **~3.35** -> Stage 2: **~4.15** -> Stage 3–5: **~4.75** -> **Pasca Campaign M0–M11: ~4.90 / 5.00**)

> [!NOTE]
> **Pembaruan Pasca Stage 1–5 & Engineering Excellence Campaign M0–M11 (5 Desember 2026):** Diagram dan tabel baseline di bawah tetap mempertahankan kondisi saat audit awal (`2.75 / 5.00`) sebagai arsip perbandingan historis. Pasca penyelesaian Stage 1–5 dan seluruh milestone M0–M11 (**ProjectStarter v2.1**), rata-rata kematangan berada pada tingkat *Mature / Enterprise-Ready* (**~4.90 / 5.00**): **Modularity & Extensibility** (`4.9` — 16 ekstensi [14 default-aktif + 2 opt-in ketat], 19/19 kontrak IoC aktif, konsolidasi `FormBuilderEditor` & SOP `ServiceStatusManager` + `WorkflowEngineService`, serta penghapusan bersih standalone `WorkflowStudio` dan `IamAccessRequest*`), **Security & Authz** (`4.9` — 0 CVE, Strict CSP live, 31/31 Policies teruji, `SEC-M14`/`L02..L06`/`I02` & SOP IDOR/ReDoS tertutup, opt-in SSO OIDC & PII-redacted AI Copilot), **Database & Seeders** (`4.9` — 30 migrasi / 83 tabel terdefinisi, +13 hot-path composite indexes `2026_12_05_000022`, pemisahan aman `SystemBootstrapSeeder` vs `DemoSeeder`, 16 factories), **Performance & Bundle** (`4.8` — `User::highestRoleLevel()` `-92.6%` query, `StatusRegistry` `-99.5%` query, Vite `public/build/assets` `3.64 MB` [`3,818,523` bytes] / `vendor.css` `1,246.44 kB`), serta **Testing, UI/UX & Quality** (`4.9` — **616 passed, 6 skipped, 0 failed / 9,408 assertions**, **Pint 100% PASS**, **7-Gate UI/UX PASS** dengan Chrome DevTools QA `320px–1440px` Light & Dark Mode).

```mermaid
xychart-beta
    title "xProject Architecture Maturity Profile (0-5 Scale)"
    x-axis ["Arch", "Mod", "Auth", "Authz", "Users", "Cfg", "DB", "API", "Notif", "Audit", "Queue", "Stor", "Sec", "Perf", "Test", "Docs", "DX", "Ops", "Ext", "Maint"]
    y-axis "Maturity Score" 0 --> 5
    bar [3, 3, 3, 2, 3, 3, 3, 1, 3, 4, 4, 3, 2, 2, 3, 2, 3, 3, 3, 2]
```

---

## 3. Penilaian Rinci Seluruh 20 Aspek

| # | Aspek | Skor | Bukti Utama | Kondisi Aktual | Kelemahan Utama | Target Peningkatan |
| :---: | :--- | :---: | :--- | :--- | :--- | :--- |
| 1 | **Application Architecture** | **3** | `app/Platform/`, `app/Extensions/`, `app/Modules/`, `bootstrap/app.php` | Arsitektur Modular Monolith 4 lapis berbasis Laravel 13 native dengan `0` upward import ke `app/Extensions/`. | Koeksistensi 50 compatibility shims, 4 duplikat implementasi nyata, dan `AuditableModel -> FormAnswer`. | **4.5** — Hapus dual-stack & putus seluruh boundary violation. |
| 2 | **Modularity** | **3** | `config/platform.php`, `PlatformExtensionsServiceProvider`, 10 extensions | 10 ekstensi aktif memakai `PlatformExtensionContract` & migrasi per ekstensi. | Ekstensi phantom `workflow`, bug boot targeted rollout (`auth()->user() === null`), hard FK `service_catalog -> forms`. | **4.5** — Selesaikan `workflow`, pisahkan boot Tier 1 vs Tier 2, deklarasikan dependensi ekstensi. |
| 3 | **Authentication** | **3** | `FortifyServiceProvider`, `AuthenticateAttemptGuard`, `OtpChallengeService` | Web login/2FA/OTP lintas kanal (Email+WA), single-session DB, lock akun, safe intended URL. | `User` belum `MustVerifyEmail`, bypass `must_change_password` di `/system/*`, oracle enumerasi OTP, API login tanpa throttle/expiry/2FA, `UserActivity` sebelum `StartSession`. | **4.5** — Tutup seluruh celah `SEC-H04/H05/H14/H16` & perketat API login. |
| 4 | **Authorization** | **2** | `UnifiedAuthorizationService`, 23 Policies, `/system/iam/*` | Mesin evaluasi 6-tahap terpusat + skala `0–100` + Sudo Mode + Simulator sangat kuat secara desain. | **4 celah eskalasi privilege Critical** (`IamAccessManager`, `IamRoleDetail`, `IamAccessRequestDetail`, `IamUserOverrideManager`, `Api\UserController::store`), fail-open `WithBulkAction`, 2 Policy role-hardcoded. | **4.5** — Terapkan otorisasi backend + hierarki pada seluruh mutasi & persistent Livewire middleware. |
| 5 | **User Management** | **3** | `TableUserList`, `UserFormModal`, `PageUserDetail`, `UserPolicy` | Web CRUD, ubah role dengan Sudo Mode, detail audit, trash/restore. | Tidak ada kontrol Web UI suspend `status_account`; `export()` crash (`UsersExport`); `Api\UserController` rusak & IDOR. | **4.0** — Tambah UI suspend, perbaiki export, rekonstruksi penuh User API. |
| 6 | **Configuration Management** | **3** | `TypedWebSettingsRepository`, `config/*.php` (38), `IamSetting` | Hierarki 3 lapis (`.env` -> `config/` -> DB), 2-tier cache `web_settings`, sanitasi GD branding. | 187 kunci `env()` hilang dari `.env.example`, bug `CACHE_DRIVER` di `config/cache.php`, `IamSetting::get()` un-cached, 2 `env()` di luar `config/`. | **4.5** — Sinkronkan `.env.example`, cache `IamSetting`, nol `env()` luar-config. |
| 7 | **Database Design** | **3** | 16 migrations (72 tabel), multi-driver PG/MySQL/SQLite | Skema baseline bersih + migrasi kondisional ekstensi + PG partitioning & GIN pada audit. | 14 model orphan, 7 benturan `SoftDeletes+UNIQUE`, 15+ indeks FK hilang, PG partition rot (tanpa scheduler), 5 tabel high-growth tanpa pruning. | **4.5** — Bersihkan orphan, tambah indeks FK & pruning, otomasi partisi PG bulanan. |
| 8 | **API Architecture** | **1** | `routes/api.php` (35 endpoint), `Api/*`, vendor `mapku` & `waku` | Sanctum + `InjectApiMeta` + amplop JSON untuk 404/405/422. | 0% test pada 6 controller API, crash SQL kolom legacy, celah kritis `NotificationController` & `notifikasi`, amplop error tak konsisten, rate limit dicabut, tanpa OpenAPI/versioning `/api/v1`, route vendor terbuka. | **4.0** — Versioning `/api/v1`, konsolidasi envelope semua status, OpenAPI, 100% test API. |
| 9 | **Notification System** | **3** | `NotificationOrchestrator`, 4 channels, `UserPreferenceResolver`, Reverb | Orkestrasi 4 kanal + idempotensi + preferensi terkunci (`otp`/`security_alert`) + Reverb realtime. | Dead queue retry (exception ditelan), N+1 send, `wire:poll.15s` global di header, 38 route `/waku/*` tanpa IAM, PII di `jobs.payload` & `SendWhatsAppMessage`. | **4.5** — Pulihkan retry queue, matikan polling global berlebih, lindungi `/waku/*`. |
| 10 | **Logging and Audit** | **4** | `app/Platform/Audit/*`, `UnifiedAuditExplorer`, `MyActivityLog` | Ledger tunggal 8 stream dengan HMAC-SHA-256, PII redactor, Correlation ID, dan arsip terenkripsi. | Prefix-deletion blindspot verifier, lock-timeout fallthrough, tanpa auto-partisi PG bulanan, `hmac_secret` ikut `APP_KEY`, viewer legacy `UserActivityLogPage` crash SQL 500. | **5.0** — Tutup celah verifier/lock/partisi, hapus viewer legacy, perluas `AuditableModel`. |
| 11 | **Background Processing** | **4** | `app/Platform/TaskQueue/*`, `SchedulerAllowlistService`, 21 jobs | Scheduler Task V.1.0 solid: heartbeat, PID recovery, Redis `SCAN`, anti-RCE allowlist, download jail. | `ScanStorageOrphansJob` crash, `BackupDatabaseJob` salah queue `'backup'`, `WithBulkAction::pluck()` RAM, bug `BulkLogicActionJob`/`BulkFirewallActionJob`. | **5.0** — Perbaiki 4 bug job, tegakkan murni Gmail Exclusion Model. |
| 12 | **File Management** | **3** | `MediaController`, `MediaPolicy`, `PathJail`, `CloudStorageManager`, `StorageService` | Media Vault fail-closed + signed URL + paksa `attachment` non-raster + 3 cloud provider + file manifest registry. | **Critical** disk "private" di `storage/app/public`, `FileScannerContract` 0 pemanggil, dual-stack cloud, `GoogleDriveProvider::delete` tanpa jail, `StorageFilesystemBridge` OOM. | **4.5** — Isolasi disk privat sejati, aktifkan `FileScannerContract`, hapus stack lama. |
| 13 | **Security** | **2** | `EncryptedFieldService`, `UrlSafetyValidator`, `SecurityHeaders`, `FirewallService` | Primitif kriptografi, SSRF validator, & AST SQL validator kelas enterprise. | **12 temuan Critical**, **16 High**, **43 Composer + 19 NPM advisories**, WAF skip route valid, auto-block IP crash, 8 policy unenforced, CSP prod patah. | **4.5** — Selesaikan 100% remediasi `P0` & `P1` serta automasi SAST/audit CI. |
| 14 | **Performance** | **2** | `StreamingXlsxWriter`, `WithProgressiveDeferredLoad`, `vendor.css` | Streaming XLSX `O(1)` & Redis `SCAN` sangat baik. | Payload awal 7,5 MB (DashLite + Trezo + 30 JS), global `wire:poll.15s`, N+1 `highestRoleLevel()` di `Gate::before`, 43,1% adopsi deferred load, 4 titik OOM. | **4.0** — Hapus Trezo & library mati (<1 MB payload), optimasi hot-path DB & OOM. |
| 15 | **Testing** | **3** | `tests/` (101 file, ~507 test), `phpunit.xml` SQLite `:memory:` | Cakupan Feature test luas pada Core/Extensions/CLI dengan isolasi SQLite in-memory. | 0% test pada 6 API controller, 11/23 Policy tak diuji, hanya 5% model punya Factory (`BackupFactory` rusak), 7 test menyentuh `storage/` riil, 0 browser E2E test. | **4.5** — Tutup blind spot API/Policy/Security, isolasi total `storage/`, tambah E2E CSP. |
| 16 | **Documentation** | **2** *(Baseline Audit)* | 403 file lama `docs/` vs `README.md` & `docs/standards/` | Blueprint modernisasi `DEC-01..16` & standar UI ada, tetapi `docs/` eksisting penuh 674 broken links, 326 file legacy SIDAK/PATEN/SELARAS, & 11 screenshot usang. *(Pasca rekonstruksi ini naik ke level **4** — perlu dijaga via CI link check & screenshot baru.)* | Tanpa automasi sinkronisasi docs/OpenAPI saat kode berubah. | **4.5** — Pertahankan Single Source of Truth `docs/` via CI validation & pembaruan screenshot v2.0. |
| 17 | **Developer Experience** | **3** | `platform:init`, `create-project.sh`, `boost.json`, `<x-custom.*>` | Provisioning CLI & komponen UI reusable sangat membantu percepatan proyek baru. | Tidak ada `.git`/CI/Docker/`pint.json`, drift 11 vs 10 ekstensi, tidak ada module scaffolder (`make:platform-module`), `_ide_helper.php` usang. | **4.5** — Tambah module generator, Docker/CI template, sinkronisasi provisioning. |
| 18 | **Operational Readiness** | **3** | `/up`, `/up/ready`, `DatabaseMonitor`, `BackupRestoreCommand`, `LogViewer` | Tooling DBA, health probes, CLI-only restore, & log viewer jauh melampaui starter kit biasa. | Blocker produksi (CSP, `trustProxies('*')`, `fix-perms-laravel.sh` destruktif, seeder tanpa guard prod), belum ada OpenTelemetry/Prometheus atau structured JSON logs. | **4.5** — Bersihkan blocker produksi & tambah observability eksternal. |
| 19 | **Extensibility** | **3** | 16 `app/Platform/Contracts/*`, `app/Modules/` | Arsitektur kontrak & ekstensi sangat kondusif untuk proyek turunan. | 4 kontrak belum terpakai (`DashboardWidgetRegistry`, `FileScannerContract`, `NotificationAudienceExtensionContract`, `LookupReconciliationContract`), `HasDataScope` 0 model. | **4.5** — Aktifkan seluruh kontrak & lengkapi `Workflow` + `Webhook` extension. |
| 20 | **Maintainability** | **2** | 580 PHP files, 270 Blade views, 77 CSS/JS | `strict_types` 73,6% & return types 90,1% solid pada kode baru. | 7 God classes >1.000L, 11.710L inline CSS/JS di Blade, 50 shims + 4 duplikat, 247 silent catches, 14 model orphan, residu AMANBG/SIDAK. | **4.0** — Dekomposisi God classes, eliminasi dead code & inline Blade. |

---

## 4. Dokumen Terkait
- [Feature Gap Analysis](feature-gap-analysis.md)
- [Prioritization Matrix](prioritization.md)
- [Product Evolution Roadmap](product-roadmap.md)
- [Final Executive Audit Report](../audit/audit-summary.md)
