# Product Evolution Roadmap — xProject Platform (Phase 15)

Roadmap ini menyusun evolusi **xProject** dalam **5 tahap terurut berdasarkan dependensi teknis dan dampak risiko** (tanpa estimasi kalender yang tidak berdasar). Setiap tahap memiliki objektif, ruang lingkup, fitur/remediasi, dependensi, hasil yang diharapkan, risiko, serta *acceptance criteria* yang terukur.

```mermaid
flowchart LR
    S1["Stage 1: Security & Production Stabilization (P0)"]
    S2["Stage 2: Architecture, DB, Frontend & API Consolidation (P1)"]
    S3["Stage 3: Enterprise Operations & Complete Admin Experience (P1-P2)"]
    S4["Stage 4: Reusable Business Engines & Integration Platform (P2-P3)"]
    S5["Stage 5: Selective Opt-In Intelligent Capabilities (P3)"]

    S1 --> S2 --> S3 --> S4 --> S5
```

---

## Stage 1 — Security & Production Stabilization (`P0`) — **COMPLETED (Verified 2026-12-05)**
- **Status:** **SELESAI & TERVERIFIKASI** melalui 10 tahap eksekusi lokal pada branch `main` (`commits 6e862b4` s.d. Step 10 docs sync).
- **Objective:** Menutup seluruh celah keamanan Critical, memulihkan kompatibilitas CSP produksi, menambal CVE dependensi, serta menghilangkan seluruh *pre-production blocker*.
- **Scope:** Core Auth, Core IAM, Livewire Traits, Storage Disks, REST API kritis, CSP Frontend, Composer/NPM dependencies, Seeders & Ops Script.
- **Key Deliverables (Seluruhnya Selesai):**
  1. **[DONE]** Remediasi 100% `SEC-C01`..`SEC-C12` & `SEC-H01`..`SEC-H16` (IAM authz & hierarki, `UserController::store` & IDOR, `WithSweetAlert` allowlist, `WithCustomTraits::setProperty`, SSRF `PageDinamisForm`, isolasi disk privat, `trustProxies` CIDR, API Notification & penghapusan `notifikasi`, penegakan penuh 18 kebijakan `SecurityPolicyEnforcer` + migrasi `password_histories`, produksi Strict CSP `livewire.csp_safe=true` + 0 inline `on*` + `ToastMagic` nonce + unwrap `eval()` pada `sidebar-menu.js`).
  2. **[DONE]** Lockdown `/waku/dashboard/*` (`WAKU_DASHBOARD_ENABLED=false` + `iam.permission:whatsapp.manage`), penghapusan `xdiego1st/laravel-mapku` (3 route `/api/mapping/*`) + 8 paket unused lainnya, penghapusan `ImageEditorController`, `GeocodeController`, `UserActivityLogPage` (redirect ke `/system/audit?stream=USER_ACTIVITY`), dan `/{slug}/summary`.
  3. **[DONE]** Upgrade `laravel/framework` (`v13.45.0`), Symfony (`v8.2.0`), `phpunit/phpunit` (`13.5.1`), `web-auth/webauthn-lib` (`5.3.18`), Vite (`8.4.1`), `laravel-vite-plugin` (`3.2.1`), Tailwind (`3.4.19`), hapus `axios`.
  4. **[DONE]** Guard `app()->isProduction()` di `DatabaseSeeder`/`UsersSeeder` (kredensial lokal tidak diubah), hapus `rimraf node_modules` di `fix-perms-laravel.sh`, sinkronisasi 10 ekstensi aktual, perbaikan bug `ScanStorageOrphansJob::progressSet()`, `TableUserList::export()`, `BackupDatabaseJob`, `LogFailedLogin`, `NotificationOrchestrator` retry, `AuditIntegrityVerifier` prefix-deletion, `RecordAuditEventJob` `LockTimeoutException`, dan isolasi `storage/` pada 7 test file.
- **Dependencies:** Tidak ada (tahap fondasi mutlak).
- **Acceptance Criteria (Terverifikasi 100%):**
  - [x] Seluruh negative authorization & security regression test IAM, Livewire, Policy, Audit & REST API lulus (**529 passed, 6 skipped, 0 failed — 5.870 assertions**; `./vendor/bin/pint --test` **PASS**).
  - [x] `composer audit --locked` (**0 advisories**) & `npm audit` (**0 vulnerabilities**).
  - [x] Uji browser live di **Google Chrome Dev** dengan enforced `Content-Security-Policy` (tanpa `'unsafe-eval'`) mencatat **0 console errors & 0 CSP violations** lintas 10 rute (`/login`, `/dashboard`, `/data/user/ALL/list`, `/system/iam/roles`, `/system/iam/settings`, `/system/audit`, `/system/forms`, `/system/storage-center`, `/system/security-center`, `/system/queue-monitor`).

---

## Stage 2 — Architecture, Database, Frontend & API Consolidation (`P1`) — **COMPLETED (Verified 2026-12-05)**
- **Status:** **SELESAI & TERVERIFIKASI** melalui 10 tahap eksekusi lokal pada branch `main` (`commits dc41740` s.d. Step 10 docs sync) sesuai 4 keputusan arsitektur terkunci (`A1–A4`).
- **Objective:** Menyelesaikan transisi *Modular Monolith* yang bersih, menstandarkan REST API `/api/*` + OpenAPI 3.1, mengoptimalkan performa DB/RAM/Frontend, dan memodernisasi DevOps/CI.
- **Scope:** `app/Platform/*`, `app/Services/*`, `app/Models/*`, `database/migrations/*`, `routes/api.php`, `resources/*`, CI/CD, Docker & `.env.example`.
- **Key Deliverables (Seluruhnya Selesai):**
  1. **[DONE — A2]** Konsolidasi 5 dual-stack (hapus duplikat `CloudStorage`, `UploadBackupToCloudJob` shim tunggal, delegasi `SecurityCenterService -> SessionInventoryService`, migrasi `DashboardService` ke `web_analytics_visits`, delegasi `SendWhatsAppMessage -> WhatsAppChannel`), DTO IAM kanonis di `app/Platform/Iam/Dto/*`, decouple `AuditableModel`, perbaikan boot Tier-1 vs Tier-2 `PlatformExtensionsServiceProvider`, penghapusan 14 model orphan & 5 paket unused (`shetabit/visitor`, `deployer/deployer`, `laravel/sail`, `spatie/laravel-ignition`, `@tailwindcss/forms`), ditambah `PlatformBoundaryTest` (50 thin compatibility shims dipertahankan).
  2. **[DONE — A1]** Standarisasi `/api/*` (tanpa breaking prefix `/api/v1`) dengan amplop error JSON seragam untuk seluruh kode status (`401/403/404/405/422/429/500/503`), clamp `per_page <= 100`, perbaikan `FormFieldResource` array rules, spesifikasi **[OpenAPI 3.1](../api/openapi.yaml)**, dan cakupan uji penuh seluruh **23 Policy** (`AllPoliciesCoverageTest`) + API (`Stage2ApiEnvelopeAndEndpointsTest`).
  3. **[DONE — A4]** Migrasi `2026_12_05_000002` (backfill `permissions.group_id`) & `2026_12_05_000003` (**26 indeks FK/query**), command & jadwal bulanan `audit:ensure-partitions`, `MassPrunable` pada 5 tabel high-growth + jadwal `model:prune` (`app/Models`, `app/Platform`, `app/Extensions`), `visitors:prune`, `storage:purge-quarantine`, perbaikan 4 hotspot OOM/N+1 (`User::highestRoleLevel`, `IamSetting::get` cache 300 dtk, `StorageFilesystemBridge` 64 KB chunk streaming, `StorageService::scanUnusedTemplateAssets`, `AuditArchiveService` gzip streaming, `WithBulkAction` JSONL spill >500 IDs, `CleanUserRolesCommand` chunking), `MediaObserver`, `BackupFactory`, & explicit `$fillable`.
  4. **[DONE — A3]** Rasionalisasi Frontend: `vendor.css` turun `1,7 MB -> 1,22 MB` (hapus Trezo `style.css` & 9 CSS mati), 18 skrip mati/duplikat (~2,44 MB) dihapus dari `partials/scripts.blade.php`, `/login` detached dari `vendor.css` (`auth.css` 14,6 KB mandiri), 1.277 baris inline CSS sidebar dipindah ke `resources/css/components/sidebar.css`, tooltip supervisor dideduplikasi, polling kondisional terhadap Reverb/Echo + `.visible` pada 6 monitor, `?v=time()` diganti `filemtime()`, adopsi `WithProgressiveDeferredLoad` naik ke **92,0% (46/50)** halaman Livewire ber-rute, dan perbaikan kontras judul hero IAM di Dark Mode via `:where()` (aset `public/images` & `public/assets/images` dipertahankan).
  5. **[DONE — A4]** DevOps & Hygiene: `pint.json`, `.github/workflows/ci.yml`, `Dockerfile` (multi-stage PHP 8.4 + Node 22) + `docker/nginx.conf` + `compose.yaml`, `config/cors.php` & `config/reverb.php` origins berbasis `.env`, penghapusan koneksi `mbtiles`, sinkronisasi `.env.example`, dan **0 `env()` di luar `config/`** (lolos `php artisan config:cache`).
- **Acceptance Criteria (Terverifikasi 100%):**
  - [x] `php artisan test --do-not-record-test-run-history` lulus **547 passed, 6 skipped, 0 failed (6.121 assertions)** tanpa menyentuh `storage/` riil, mencakup seluruh API & 23 Policies.
  - [x] `./vendor/bin/pint --test` lulus **100% repo-wide**, `composer audit --locked` = **0**, `npm audit` = **0**, `csp:refactor --dry-run` = **0 pelanggaran**.
  - [x] 0 pelanggaran batas `App\Platform\*` & 0 `env()` luar-config (dijaga otomatis oleh `PlatformBoundaryTest`).
  - [x] `vendor.css` turun ke **1,22 MB (`194,75 KB` gzipped)**, `/login` bebas `vendor.css` (`auth.css` `14,6 KB`), dan inspeksi visual live Light & Dark Mode di Google Chrome Dev bersih (`0` console errors, `0` CSP violations).

---

## Stage 3 — Enterprise Operations, Governance & Complete Admin UX (`P1–P2`) — **COMPLETED (Verified 2026-12-05)**
- **Status:** **SELESAI & TERVERIFIKASI** pada branch `main` (`commits 6c45ed4`, `d173743`, `25307f6`, `bcc7cbe`, plus konsolidasi query widget `dae7386` & live Chrome Dev polish `d745f13`).
- **Objective:** Menyempurnakan seluruh fitur administrasi yang masih parsial, mengaktifkan seluruh kontrak IoC yang menganggur, dan membawa observabilitas ke standar SRE enterprise.
- **Key Deliverables (Seluruhnya Selesai):**
  1. **[DONE]** Kelengkapan Admin UX & Kontrak (`6c45ed4`): Web UI Suspend/Activate user (`UserPolicy::toggleStatus`, anti-self-suspend SUPER-ADMIN, invalidasi sesi/token via `AuthSessionInvalidator`, status filter di `TableUserList` & card di `PageUserDetail`), Create Role Mandiri modal (`IamRoleList`), jadwal `iam:expire-overrides`, Short URL Admin UI (`/system/short-urls` + `ShortUrlPolicy` + SSRF guard), serta aktivasi 3 kontrak terakhir (`LookupReconciliationContract` + `RoleLookupReconciler`, `NotificationAudienceExtensionContract` + `OrganizationUnitAudienceExtension`, dan `HasDataScope` pada `OrganizationUnit` + `User::iamScopes()`). *(Catatan pasca-M0: rute/UI self-service `IamAccessRequest*`/`MyAccessRequests` sengaja dihapus dan diuji absen pada `Step1AdminUxAndContractsTest`.)*
  2. **[DONE]** Modular Dashboard Widgets (`d173743`, `PROP-CORE-03`): aktivasi `DashboardWidgetContract` + `DashboardWidgetRegistry` dengan 4 Core Widgets (`UserStats`, `SecurityPosture`, `QueueHealth`, `AuditOverview` yang berbagi 1 kueri SQL konsolidasi `AbstractDashboardWidget::coreTelemetrySnapshot()`) + 2 Extension Widgets (`FormsActivityWidget`, `VisitorTrendWidget`), lolos budget `<= 45` kueri `this_year`.
  3. **[DONE]** Command Palette, Locale/Preferences & Announcements (`25307f6`, `PROP-CORE-01`, `PROP-CORE-02`, `PROP-ADMIN-02`): migrasi `2026_12_05_000010`, Global Command Palette (`Ctrl+K`/`Cmd+K`) CSP-safe dengan `GlobalSearchProviderContract` & 4 provider terotorisasi, Unified User Preferences + `ApplyUserPreferences` + switcher `ID/EN`, dan Scheduled Announcement Center (`/system/announcements` + banner array-cached bebas deserialisasi objek).
  4. **[DONE]** External Observability Pack, Doctor, Scaffolder CLI & Factories (`bcc7cbe`, `PROP-OPS-02`, `PROP-DX-01`, `PROP-DX-02`): `config/observability.php`, `StructuredJsonLogFormatter`, Prometheus `GET /metrics` (bearer token / IP allowlist), signed SSRF-safe alert webhooks (`AnomalyAlertService`), `php artisan platform:doctor {--json} {--strict}` (11 checks, 0 fail), `make:platform-extension` & `make:platform-module` (`--dry-run`), serta 7 model factories baru.
- **Acceptance Criteria (Terverifikasi 100%):**
  - [x] `php artisan platform:doctor` lulus `10 pass, 1 warn (APP_DEBUG local), 0 fail` & terintegrasi di `.github/workflows/ci.yml`.
  - [x] Seluruh **19/19 kontrak** di `app/Platform/Contracts/` memiliki implementasi & konsumen aktif (`0` kontrak menganggur).
  - [x] Lulus test fitur Stage 3 (`Step1`–`Step4`) serta uji live Google Chrome Dev (Light & Dark Mode + Strict CSP).

---

## Stage 4 — Reusable Business Engines & Integration Platform (`P2–P3`) — **COMPLETED (Verified 2026-12-05)**
- **Status:** **SELESAI & TERVERIFIKASI** pada branch `main` (`commits df88af3`, `730d02c`, `04edd2a`, `f0bc774`, plus OpenAPI v2.1 & policy coverage `dae7386` dan live Chrome Dev verification `d745f13`).
- **Objective:** Melengkapi kapabilitas mesin bisnis lintas-industri dan hub integrasi eksternal yang menjadikan xProject platform enterprise paripurna.
- **Key Deliverables (Seluruhnya Selesai):**
  1. **[DONE]** **Polymorphic Workflow & SOP Approval Engine (`df88af3`, `PROP-BIZ-01` + SOP Consolidation):** `app/Extensions/Workflow/` lengkap (`WorkflowExtension` `EXT_WORKFLOW_ENABLED=true`, 5 model Eloquent, migrasi SLA `2026_12_05_000011` + SOP flags `2026_12_05_000012`, `WorkflowEngineService` transaksional `lockForUpdate()`, role/permission guards, mandatory rejection note, SLA due dates, `WorkflowTransitioned`, `STREAM_WORKFLOW` audit, `FormReportingService::aggregateWorkflowStatuses()`, `WorkflowPolicy`). Tata kelola SOP kini terintegrasi langsung di `ServiceStatusManager` (`/system/dinamis-form/layanan/status-sop`) & `FormSubmissions` (standalone `WorkflowStudio` di `/system/workflows` sengaja dihapus).
  2. **[DONE]** **Outbound Webhooks Hub (`730d02c`, `PROP-INT-01`):** `app/Extensions/Webhooks/` (`WebhooksExtension`, migrasi `2026_12_05_000012`, `WebhookEndpoint` secret terenkripsi, `WebhookDelivery` `MassPrunable`, `WebhookDispatcherService` SSRF + HMAC-SHA-256 + timestamp anti-replay + circuit breaker + Sudo rotation + replay, `DeliverWebhookJob`, `WebhookPolicy`, `WebhookManager` di `/system/webhooks`).
  3. **[DONE]** **Document Generation (`PROP-BIZ-02`) & Declarative Report Builder (`PROP-BIZ-03`) (`04edd2a`):** `app/Extensions/DocumentGeneration/` (sanitasi HTML, `LetterNumberService`, tanda tangan privat base64, SHA-256 public verify `/documents/verify/{hash}`, Private Vault + manifest, `/system/documents`) dan `app/Extensions/Reporting/` (`ReportSourceContract`/`Registry`, 3 authorized sources, `StreamingXlsxWriter` + `FormulaInjectionSanitizer` + CSV PHP 8.5, `/system/reports`).
  4. **[DONE]** **Opt-In Enterprise SSO / OIDC (`f0bc774`, `PROP-INT-02`):** `app/Extensions/SsoOidc/` (`EXT_SSO_OIDC_ENABLED=false` default per `DEC-12`, PKCE S256, validasi `state`/`nonce`/JWT, pemblokiran mutlak eskalasi `SUPER-ADMIN`, break-glass local login dipertahankan, `SsoOidcPolicy`, `/system/sso-oidc`).
- **Acceptance Criteria (Terverifikasi 100%):**
  - [x] Seluruh 4 ekstensi Stage 4 lulus uji isolasi Tier-1 & otorisasi (`Step5`–`Step8`, `ExtensionsModularityAndAuthzTest`, `AllPoliciesCoverageTest`).
  - [x] Workflow, Webhooks, Document Center, & Report Builder lulus verifikasi live Chrome Dev (Light & Dark Mode + Strict CSP, 0 overflow, 0 white-leak).

---

## Stage 5 — Selective Opt-In Intelligent Capabilities (`P3`) — **COMPLETED (Verified 2026-12-05)**
- **Status:** **SELESAI & TERVERIFIKASI** pada branch `main` (`commit f58e3d1` + verifikasi penuh `dae7386`, `d745f13`).
- **Objective:** Menambahkan kapabilitas AI secara terukur, aman PII, strictly read-only, dan sepenuhnya opt-in (`EXT_AI_ASSISTANT_ENABLED=false` default per `DEC-13`).
- **Key Deliverables (Seluruhnya Selesai):**
  1. **[DONE]** **Read-Only AI Copilot (`PROP-AI-01` & `PROP-AI-02`):** `app/Extensions/AiAssistant/` (`config/ai.php`, `AiAssistantExtension`, migrasi `2026_12_05_000016`, `AiAssistantLog` `MassPrunable`, `AiProviderContract` + `LocalHeuristicAiProvider` + `HttpCompatibleAiProvider`, `AiPiiRedactionGateway`, `AiCopilotService` untuk NL Audit Filter allowlist + Human-in-the-loop Form JSON Draft + `docs/` Knowledge Search + daily token budget governance, `AiAssistantPolicy`, dan `AiCopilotWorkbench` di `/system/ai-assistant`).
- **Acceptance Criteria (Terverifikasi 100%):**
  - [x] Default opt-in nonaktif (`404` / policy deny total saat `EXT_AI_ASSISTANT_ENABLED=false`).
  - [x] `0` data PII mentah (email, NIK, telepon, Bearer/JWT, password) lolos ke provider (`Step9AiAssistantExtensionTest`).
  - [x] `0` kemampuan eksekusi mutasi database/IAM/publish (strictly read-only & human-in-the-loop).
  - [x] Full suite repo-wide (Stage 5): **575 passed, 6 skipped, 0 failed (6,546 assertions)** — diperluas pada **Campaign M0–M11** menjadi **616 passed, 6 skipped, 0 failed (9,408 assertions)**, **Pint 100% PASS**, **0 Composer/NPM advisories**, **0 CSP violations**.

---

## Engineering Excellence Campaign (M0–M11) — **COMPLETED (Verified 2026-12-05)**
- **Arsitektur & Refactoring (M1):** `FormBuilderEditor` reusable (`FormBuilder` + `ServiceSchemaBuilder`), konsolidasi SOP `ServiceStatusManager` + `WorkflowEngineService`, penghapusan `WorkflowStudio` & `IamAccessRequest*`, dukungan 1-or-2 arg `WithSweetAlert`, migrasi off `WithCustomTraits`, dan kelengkapan breadcrumbs `admin.profile.*`.
- **Database, Seeders & CLI (M2–M4):** `30` migrasi (`+13` hot-path composite indexes `2026_12_05_000022` & 3 migrasi SOP), pemisahan `SystemBootstrapSeeder` (aman di produksi, non-overwriting) vs `DemoSeeder` (guarded non-prod), `16` factories valid, guard `--dry-run`/`--force` pada command destruktif, sinkronisasi 16 ekstensi di `scripts/` & `PlatformInitCommand`, serta `withoutOverlapping()` + `onOneServer()` di seluruh 14 jadwal `routes/console.php`.
- **Security, Performa & Bundle (M5–M8):** Penutupan IDOR `ServiceStatusManager` & ReDoS `FormBuilderEditor`, `SEC-M14` (DOMParser HTML sanitizer di `quill-editor.js`), `SEC-L02`..`SEC-L06`, `SEC-I02`, memoization `User::highestRoleLevel()` (`-92.6%` query) & `StatusRegistry` (`-99.5%` query), 7-Gate UI/UX compliance penuh (0 `wire:confirm`/dead dispatches/native `<select>`), pembersihan 857 berkas mati (`-73.23 MB`), serta Vite build `public/build/assets` **`3.64 MB` (`3,818,523` bytes)** (`vendor.css` **`1,246.44 kB`**, `0` warning).
- **Verifikasi Akhir (M9–M11):** **616 passed, 6 skipped, 0 failed (9,408 assertions)**, Chrome DevTools QA `320px–1440px` Light & Dark Mode + ID/EN **PASS**, `./vendor/bin/pint --test` **PASS**, `csp:refactor --dry-run` **0 violations**, `platform:doctor --json` **0 fail**.

---

## Dokumen Terkait
- [Current State & Maturity Assessment](current-state.md)
- [Feature Gap Analysis](feature-gap-analysis.md)
- [Prioritization Matrix](prioritization.md)
- [Final Executive Audit Report](../audit/audit-summary.md)
