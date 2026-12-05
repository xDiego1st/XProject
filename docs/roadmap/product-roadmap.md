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

## Stage 3 — Enterprise Operations, Governance & Complete Admin UX (`P1–P2`)
- **Objective:** Menyempurnakan seluruh fitur administrasi yang masih parsial, mengaktifkan kontrak IoC yang menganggur, dan membawa observabilitas ke standar SRE enterprise.
- **Scope:** Core IAM, Core Security, Core Dashboard, Core Ops, `short_urls`, `organization_scope`, Developer CLI.
- **Key Deliverables:**
  1. Penegakan nyata 8 kebijakan `SecurityPolicyEnforcer` (`require_2fa`, `mandatory_2fa_roles`, `session_timeout_minutes`, `password_expiry_days`, `ip_whitelist`, dll.) + `MustVerifyEmail` + `ensure.has.set.profile` menyeluruh + `UserActivity` di grup `web`.
  2. Kelengkapan Admin UX: tombol Suspend/Activate user di Web UI, Self-Service Access Request (`PROP-ADMIN-01`), Create Role mandiri, Short URL Admin UI, aktivasi `FileScannerContract`, pengaitan `HasDataScope` & `User::iamScopes()`, serta aktivasi `DashboardWidgetRegistry` (`PROP-CORE-03` untuk memecah `DashboardService` 1.666L).
  3. External Observability Pack (`PROP-OPS-02`: structured JSON logs, Prometheus `/metrics`, alert webhooks Slack/Teams/PagerDuty) + `php artisan platform:doctor` (`PROP-DX-02`).
  4. Global Command Palette (`Ctrl+K`, `PROP-CORE-01`), Unified User Preferences + Locale Switcher `id`/`en` (`PROP-CORE-02`), Announcement Center (`PROP-ADMIN-02`), serta Module Scaffolding CLI (`PROP-DX-01`) + Factory lengkap.
- **Dependencies:** Stage 2 selesai.
- **Expected Outcomes:** Seluruh 18 kebijakan Security Center ditegakkan 100%, nol fitur inti *half-built*, onboarding modul baru di `app/Modules/` berstandar otomatis.
- **Risks:** Penegakan 2FA wajib & session timeout ketat memerlukan komunikasi perubahan ke pengguna pada proyek turunan yang sudah berjalan.
- **Acceptance Criteria:**
  - `platform:doctor` lulus 100% di CI & staging.
  - Seluruh 16 kontrak di `app/Platform/Contracts/` memiliki konsumen aktif (atau dicabut bila tidak relevan).
  - Pembaruan 11 screenshot `docs/assets/screenshots/` menggunakan UI bersih xProject v2.0.

---

## Stage 4 — Reusable Business Engines & Integration Platform (`P2–P3`)
- **Objective:** Melengkapi kapabilitas mesin bisnis lintas-industri dan hub integrasi eksternal yang menjadikan xProject platform enterprise paripurna.
- **Scope:** `app/Extensions/Workflow/`, `app/Extensions/Webhooks/`, `app/Extensions/DocumentGeneration/`, `app/Extensions/Reporting/`, `app/Extensions/SsoOidc/`.
- **Key Deliverables:**
  1. **Polymorphic Workflow & Approval Engine (`PROP-BIZ-01`):** implementasi lengkap `app/Extensions/Workflow/` terintegrasi dengan `DynamicForms`, `UnifiedAuditLogger`, dan `NotificationOrchestrator`.
  2. **Outbound Webhook & Integration Hub (`PROP-INT-01`):** subscriber management, HMAC signing, `UrlSafetyValidator`, exponential retry, dead-letter & replay UI.
  3. **Declarative Report Builder (`PROP-BIZ-03`)** & **Unified Document Generation Pipeline (`PROP-BIZ-02`):** memadukan `DocumentNumbering` + `DigitalSignature` + PDF/DOCX aman (`dompdf` tanpa remote fetch).
  4. **Optional Enterprise SSO / OIDC Extension (`PROP-INT-02`):** default `false`, mendukung Entra ID / Keycloak / Google Workspace tanpa mengotori Core Auth (`DEC-12`).
- **Dependencies:** Stage 3 selesai (terutama API `/api/v1`, `HasDataScope`, dan Queue/Observability matang).
- **Expected Outcomes:** Proyek turunan dapat langsung merakit alur bisnis kompleks (form -> persetujuan multi-tahap -> penerbitan dokumen bernomor & bertanda tangan -> webhook ke ERP) secara deklaratif.
- **Risks:** Pertambahan kompleksitas ekstensi — wajib dijaga ketat oleh Tier-1 toggle agar proyek sederhana tetap ringan.
- **Acceptance Criteria:**
  - Setiap ekstensi baru lulus uji isolasi (dapat dinyalakan/dimatikan di `config/platform.php` tanpa mematahkan migrasi maupun test Core).
  - Workflow engine teruji transisi multi-role, rejection, SLA, dan audit trail.

---

## Stage 5 — Selective Opt-In Intelligent Capabilities (`P3`)
- **Objective:** Menambahkan kapabilitas AI secara terukur, aman PII, dan sepenuhnya opt-in hanya untuk kasus penggunaan ber-ROI jelas.
- **Scope:** Ekstensi terpisah `app/Extensions/AiAssistant/` (`EXT_AI_ASSISTANT_ENABLED=false` default).
- **Key Deliverables:**
  1. **Read-Only AI Diagnostics & Natural Language Audit/Log Explorer (`PROP-AI-01`):** selalu melalui `AuditPiiRedactor` & `DatabasePiiSanitizer` sebelum dikirim ke provider LLM (atau mendukung endpoint lokal/private VPC).
  2. **AI Schema & Documentation Copilot (`PROP-AI-02`):** membantu pembuatan draf skema `DynamicForms` dan pencarian interaktif `docs/`.
- **Dependencies:** Stage 3 & Stage 4 selesai, kebijakan tata kelola data & batas biaya token ditetapkan.
- **Expected Outcomes:** Peningkatan produktivitas analis/admin tanpa mengorbankan determinisme, privasi data, maupun biaya operasional Core.
- **Risks:** Kebocoran PII, *prompt injection*, dan variabilitas biaya API LLM.
- **Acceptance Criteria:**
  - 0 data PII mentah keluar dari batas jaringan (diverifikasi test redaksi otomatis).
  - 0 kemampuan eksekusi mutasi database/IAM langsung oleh model AI (strictly read-only / human-in-the-loop draft).

---

## Dokumen Terkait
- [Current State & Maturity Assessment](current-state.md)
- [Feature Gap Analysis](feature-gap-analysis.md)
- [Prioritization Matrix](prioritization.md)
- [Final Executive Audit Report](../audit/audit-summary.md)
