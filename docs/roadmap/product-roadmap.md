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

## Stage 2 — Architecture, Database, Frontend & API Consolidation (`P1`)
- **Objective:** Menyelesaikan transisi *Modular Monolith* yang bersih, menstandarkan REST API `/api/v1/*`, mengoptimalkan performa DB/RAM/Frontend, dan memodernisasi DevOps/CI.
- **Scope:** `app/Platform/*`, `app/Services/*`, `app/Models/*`, `database/migrations/*`, `routes/api.php`, `resources/*`, CI/CD & CLI provisioning.
- **Key Deliverables:**
  1. Konsolidasi 5 dual-stack (hapus `app/Services/CloudStorage/*`, `WaNotificationService`, `SessionInventoryService` atau satukan, hapus 14 orphan models & dead AMANBG/SIDAK code, perbaiki `AuditableModel -> FormAnswer` & boot bug `PlatformExtensionsServiceProvider:109-112`, cabut 12 paket unused).
  2. Rekonstruksi REST API `/api/v1/*` lengkap dengan amplop error seragam untuk semua kode HTTP, OpenAPI 3.1 spec, rate limit konsisten, dan 100% test coverage untuk 6 controller API + 11 Policy yang selama ini kosong.
  3. Migrasi indeks FK PostgreSQL (15+ indeks), auto-partition scheduler `audit:ensure-partitions`, `MassPrunable` pada 6 tabel high-growth, perbaikan `AuditIntegrityVerifier` (prefix-deletion) & `RecordAuditEventJob` (`LockTimeoutException`), pemisahan `AUDIT_HMAC_SECRET`, dan perbaikan 4 titik OOM (`WithBulkAction` murni Gmail Exclusion, `StorageFilesystemBridge`, `StorageService`, `AuditArchiveService`).
  4. Rasionalisasi Frontend: hapus tema **Trezo** & library mati (TinyMCE, FullCalendar, Quill duplikat, 46 MB aset template) sehingga payload awal `< 1 MB`, hentikan global `wire:poll.15s` saat Echo aktif, tuntaskan adopsi `WithProgressiveDeferredLoad` (`>= 90%` halaman admin), pindahkan inline CSS `sidebar.blade.php` ke Vite.
  5. DevOps & DX: inisialisasi `.git`/`.gitignore`/CI pipeline/`pint.json`/Docker, lengkapi `.env.example`, perbaiki `CACHE_STORE` & 2 `env()` luar-config, sinkronkan `platform:init`/`create-project.sh` (plus random Reverb secret), dan isolasi total 7 test yang menyentuh `storage/`.
- **Dependencies:** Stage 1 selesai.
- **Expected Outcomes:** Skor kematangan arsitektur naik dari `2.75` menuju `>= 4.00`, nol dual-stack, nol OOM pada beban besar, payload admin turun >80%.
- **Risks:** Menghapus 50 compatibility shims & Trezo CSS dapat memengaruhi view legacy jika tidak diverifikasi dengan visual regression check Dark/Light Mode.
- **Acceptance Criteria:**
  - `php artisan test` lulus 100% tanpa menyentuh direktori `storage/` riil dan mencakup seluruh API & Policy.
  - 0 pelanggaran arah impor `App\Platform\*` (diverifikasi oleh architectural test otomatis).
  - Initial uncompressed admin asset payload `< 1.5 MB` (`< 350 KB` gzipped) & halaman Login tidak memuat `vendor.css`.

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
