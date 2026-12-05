# Dokumentasi Teknis & Status Produk — xProject (`ProjectStarter v2.1`)

<p align="center">
  <img src="assets/logo/logo.svg" alt="ProjectStarter / xProject Logo" width="240">
</p>

> **Single Source of Truth untuk pemahaman teknis, arsitektur, mekanisme internal, postur keamanan, kualitas kode, dan roadmap evolusi platform xProject.**
> Diverifikasi langsung terhadap source code dan konfigurasi aktual pada workspace (Audit Read-Only Baseline + **Stage 1–5** + **Engineering Excellence Campaign M0–M11** terverifikasi 5 Desember 2026: **16 Ekstensi [14 default-aktif + 2 opt-in ketat]**, **19 Kontrak IoC 100% aktif**, **31 Policies teruji**, **616 passed, 6 skipped, 0 failed (9,408 assertions)**, **Pint 100% PASS**, **`0` Composer/NPM advisories**, **OpenAPI 3.1 v2.1.0**, **`platform:doctor` 0 fail**, **CI/Docker**, dan **7-Gate UI/UX + Strict CSP + Light/Dark Mode lulus Chrome DevTools QA**).

---

## Ringkasan Cepat Kondisi Platform (Verified Facts — Pasca Stage 1–5)

| Dimensi | Kondisi Aktual Terverifikasi | Referensi Utama |
| :--- | :--- | :--- |
| **Identitas Platform** | **ProjectStarter v2.1 (`xProject`)** — Fondasi *Enterprise Application Platform* modular berbasis PHP & Laravel | [Project Overview](overview/project-overview.md) |
| **Runtime & Framework** | PHP **8.5.13** (`^8.3`), Laravel **13.45.0**, Livewire **4.4.8** (`csp_safe=true`), Jetstream **5.5.3**, Sanctum **4.3.3**, Spatie Permission **6.25.0**, Reverb **1.12.0**, Vite **8.4.1** | [Technology Stack](overview/technology-stack.md) |
| **Arsitektur Aktual** | **Modular Monolith 4 Lapisan Matang** (`Platform`, `Contracts`, `Extensions`, `Modules`): **19 kontrak IoC 100% aktif**, konsolidasi `FormBuilderEditor` (dipakai `FormBuilder` & `ServiceSchemaBuilder`), konsolidasi SOP approval ke `ServiceStatusManager` + `WorkflowEngineService` (standalone `WorkflowStudio` & legacy `IamAccessRequest*` dihapus), `0` `env()` di luar `config/`, batas lapisan dijaga `PlatformBoundaryTest` & `platform:doctor` | [System Architecture](architecture/system-architecture.md), [Modular Monolith](architecture/modular-monolith.md) |
| **Modul & Ekstensi** | **10 Core Platform Subsystems** (+ Command Palette `Ctrl+K`, Locale/Preferences `id`/`en`, Announcements, Modular Widgets, Observability Pack), **16 Ekstensi Terdaftar** (**14 default-aktif** termasuk `workflow`, `webhooks`, `document_generation`, `reporting` + **2 opt-in ketat** `sso_oidc` & `ai_assistant`), serta Scaffolder CLI (`make:platform-extension` / `make:platform-module`) | [Module Catalog](modules/module-catalog.md) |
| **REST API & Policies** | **32 route `/api/*`** (`31` endpoint + `fallback`) + `/metrics` + `/documents/verify/{hash}` terstandarisasi dengan amplop error JSON seragam (`401/403/404/405/422/429/500/503`), `per_page <= 100`, spesifikasi **[OpenAPI 3.1 v2.1.0](api/openapi.yaml)**, dan cakupan uji untuk seluruh **31 Policy** | [API Architecture](api/README.md), [API Endpoints](api/endpoints.md) |
| **Basis Data & Performa** | **30 migrasi non-destruktif** (`14` core + `16` ekstensi, `83` tabel terdefinisi, +13 hot-path composite indexes `2026_12_05_000022`, auto-partisi PG bulanan `audit:ensure-partitions`, `MassPrunable` penuh), pemisahan **`SystemBootstrapSeeder`** (aman di produksi, non-overwriting) vs **`DemoSeeder`** (guarded non-prod), **Vite build `public/build/assets` = `3.64 MB` (`3,818,523` bytes)** (`26` file, `vendor.css` **`1,246.44 kB`**, `app.css` `245.46 kB`, `0` warning), memoization `User::highestRoleLevel()` & `StatusRegistry` | [Database Overview](database/README.md), [Performance Audit](quality/performance-audit.md) |
| **Keamanan, CI & Pengujian** | **12/12 Critical**, **16/16 High**, dan seluruh temuan lanjutan (`SEC-M14`, `SEC-L02`..`SEC-L06`, `SEC-I02`, SOP IDOR/ReDoS) selesai, **0 Composer/NPM advisories**, **7-Gate UI/UX (SweetAlert2, ToastMagic, Select2+Clear X, Dual-Theme Modals) + Strict CSP + Light/Dark Mode** lulus live Chrome DevTools (`320px–1440px`), **616 passed, 6 skipped, 0 failed (9,408 assertions)**, **Pint PASS 100%**, `platform:doctor` (`0` fail), CI `.github/workflows/ci.yml` + `Dockerfile` + `compose.yaml` | [Security Audit Findings](security/audit-findings.md), [Maturity Assessment](roadmap/current-state.md) |

---

## Peta Navigasi Berdasarkan Peran

- **Developer Baru (Onboarding):** mulai dari [Getting Started](development/getting-started.md) -> [Project Overview](overview/project-overview.md) -> [Local Setup](development/local-setup.md) -> [Coding Conventions](development/coding-conventions.md) -> [Module Development](development/module-development.md).
- **Software / Enterprise Architect:** pelajari [System Architecture](architecture/system-architecture.md) -> [Modular Monolith Assessment](architecture/modular-monolith.md) -> [Module Architecture](architecture/module-architecture.md) -> [Dependency Map](architecture/dependency-map.md) -> [Entity Relationship](database/entity-relationship.md).
- **Security Auditor & AppSec:** tinjau [Security Overview](security/security-overview.md) -> [Security Audit Findings](security/audit-findings.md) -> [Security Recommendations](security/recommendations.md) -> [Authentication](mechanisms/authentication.md) & [Authorization](mechanisms/authorization.md).
- **DevOps & SRE:** baca [Configuration](operations/configuration.md) -> [Deployment Overview](operations/deployment-overview.md) -> [Queue Management](operations/queue-management.md) -> [Scheduling](operations/scheduling.md) -> [Backup & Recovery](operations/backup-recovery.md) -> [Monitoring](operations/monitoring.md).
- **Product & Engineering Lead:** baca [Executive Audit Report](audit/audit-summary.md) -> [Maturity Assessment](roadmap/current-state.md) -> [Feature Gap Analysis](roadmap/feature-gap-analysis.md) -> [Feature Proposals](roadmap/feature-proposals.md) -> [Prioritization](roadmap/prioritization.md) -> [Product Roadmap](roadmap/product-roadmap.md).

---

## Indeks Lengkap Direktori `docs/`

### 1. Gambaran Umum (`overview/`)
- [Project Overview](overview/project-overview.md) — Identitas xProject, sejarah evolusi, dan 16 Keputusan Arsitektur (`DEC-01` s.d. `DEC-16`).
- [Product Vision](overview/product-vision.md) — Visi platform enterprise reusable dan evaluasi keselarasan terhadap implementasi aktual.
- [Technology Stack](overview/technology-stack.md) — Inventaris lengkap 39 paket Composer, 10 paket NPM, aset vendor frontend, serta penilaian pemakaian.
- [Glossary](overview/glossary.md) — Kamus istilah arsitektur, IAM, audit, UI, dan ekstensi xProject.

### 2. Arsitektur Sistem (`architecture/`)
- [System Architecture](architecture/system-architecture.md) — Arsitektur 4 lapisan, pemisahan domain, dan diagram topologi sistem.
- [Modular Monolith Assessment](architecture/modular-monolith.md) — Penilaian mendalam berbasis bukti atas batas modul, *upward imports*, dan koeksistensi legacy.
- [Application Lifecycle](architecture/application-lifecycle.md) — Alur request Web/API, ServiceProvider, middleware stack, console, queue, broadcasting, dan frontend.
- [Architecture Module Control](architecture/module-architecture.md) — Kontrol Ekstensi 2-Lapis (`config/platform.php` + Feature Flags) dan katalog 19 kontrak IoC (`app/Platform/Contracts/`).
- [Dependency Map](architecture/dependency-map.md) — Diagram ketergantungan antar-modul, *shared services*, coupling, serta pemisahan Core vs Optional.

### 3. Katalog & Dossier Modul (`modules/`)
- [Modules Index](modules/README.md) & [Complete Module Catalog](modules/module-catalog.md)
- **Core Platform Subsystems:**
  - [Core Auth & Users](modules/core-auth-and-users/README.md)
  - [Core IAM](modules/core-iam/README.md) & [Permissions & Policies Matrix](modules/core-iam/permissions.md)
  - [Core Audit Ledger](modules/core-audit-ledger/README.md)
  - [Core Security Center](modules/core-security-center/README.md)
  - [Core System Operations](modules/core-system-operations/README.md)
  - [Core Task Queue (Scheduler Task V.1.0)](modules/core-task-queue/README.md)
  - [Core Storage & Media Vault](modules/core-storage-media/README.md)
  - [Core Notifications](modules/core-notifications/README.md)
  - [Core Settings, Sidebar & UI Kit](modules/core-settings-and-ui/README.md)
  - [Smart Navigation Confirmation](modules/smart-navigation-confirmation/README.md)
- **Configurable Extensions (14 Default-Aktif + 2 Opt-In Ketat):**
  - [Dynamic Forms (`dynamic_forms`)](modules/ext-dynamic-forms/README.md)
  - [Workflow & Approval Engine (`workflow` — terintegrasi SOP Layanan)](modules/ext-workflow/README.md)
  - [Service Catalog (`service_catalog`)](modules/ext-service-catalog/README.md)
  - [Import / Export (`import_export`)](modules/ext-import-export/README.md)
  - [Campaigns (`campaigns`)](modules/ext-campaigns/README.md)
  - [Organization Scope (`organization_scope`)](modules/ext-organization-scope/README.md)
  - [Document Numbering (`document_numbering`)](modules/ext-document-numbering/README.md)
  - [Digital Signature (`digital_signature`)](modules/ext-digital-signature/README.md)
  - [API Access Keys (`api_access_keys`)](modules/ext-api-access-keys/README.md)
  - [Visitor Analytics & Short URLs (`visitor_analytics`, `short_urls`)](modules/ext-visitor-and-short-url/README.md)
  - [Outbound Webhooks Hub (`webhooks`)](modules/ext-webhooks/README.md)
  - [Unified Document Generation (`document_generation`)](modules/ext-document-generation/README.md)
  - [Declarative Report Builder (`reporting`)](modules/ext-reporting/README.md)
  - [Opt-In Enterprise SSO / OIDC (`sso_oidc` — default `false`)](modules/ext-sso-oidc/README.md)
  - [Opt-In Read-Only AI Copilot (`ai_assistant` — default `false`)](modules/ext-ai-assistant/README.md)

### 4. Master Feature Registry (`features/`)
- [Feature Registry Guide](features/README.md) — Konvensi Feature ID & definisi status implementasi.
- [Master Feature Inventory](features/feature-inventory.md) — Sumber referensi tunggal seluruh 66 fitur xProject beserta bukti file dan kelengkapan.

### 5. Mekanisme Internal & Workflow (`mechanisms/`)
- [Authentication](mechanisms/authentication.md) — Login Web/API, OTP Email/WA, 2FA, throttling, lockout, dan invalidasi sesi.
- [Authorization](mechanisms/authorization.md) — Engine 6-tahap `UnifiedAuthorizationService`, skala role `0–100`, 23 Policy, Gate, Middleware, UI vs Backend.
- [User Lifecycle](mechanisms/user-lifecycle.md) — Alur buat akun, aktivasi/lock/suspend, role/override, manajemen password, soft/force delete.
- [Settings & Configuration](mechanisms/settings.md) — Hierarki 3 lapis (`.env`, `config/`, `web_settings`/`iam_settings`), caching, dan raster upload.
- [File Storage & Media Vault](mechanisms/file-storage.md) — Upload, `PathJail`, `MediaPolicy`, signed URL, 3 cloud provider, dan orphan quarantine.
- [Notifications](mechanisms/notifications.md) — `NotificationOrchestrator`, 4 kanal (In-App, Mail, WAKU WA, Reverb), preferensi, dan read tracking.
- [Logging & Audit Trail](mechanisms/logging-audit.md) — `CorrelationContextMiddleware`, `AuditPiiRedactor`, rantai HMAC-SHA-256, partisi, dan arsip.
- [Queue & Background Jobs](mechanisms/queue-jobs.md) — Scheduler Task V.1.0, `TrackedJob`, `JobProgress`, recovery, allowlist scheduler, 21 job (`app/Jobs`), 20 command, 14 jadwal.
- [Error Handling](mechanisms/error-handling.md) — Penanganan exception Web vs API di `bootstrap/app.php` dan `ErrorExperienceCatalog` (15 kode HTTP).

### 6. Basis Data & Model Data (`database/`)
- [Database Overview](database/README.md)
- [Schema Overview & Migrations](database/schema-overview.md)
- [Entity Relationship Diagrams (ERD)](database/entity-relationship.md)
- [Complete Table Catalog (83 Tables)](database/table-catalog.md)
- [Data Integrity & Schema Quality](database/data-integrity.md)

### 7. Keamanan (`security/`)
- [Security Summary](security/README.md)
- [Security Controls & Threat Model](security/security-overview.md)
- [Security Audit Findings](security/audit-findings.md)
- [Remediation Recommendations](security/recommendations.md)

### 8. Kualitas Kode, Performa & Pengujian (`quality/`)
- [Code Quality Audit](quality/code-quality.md)
- [Performance Audit](quality/performance-audit.md)
- [Testing Strategy & Coverage Inventory](quality/testing-strategy.md)
- [Technical Debt Register](quality/technical-debt.md)

### 9. Pengembangan & Standar (`development/` & `standards/`)
- [Getting Started](development/getting-started.md)
- [Local Setup & Provisioning](development/local-setup.md)
- [Coding Conventions](development/coding-conventions.md)
- [Module & Extension Development](development/module-development.md)
- [Troubleshooting](development/troubleshooting.md)
- **Standar UI & Performa Terpelihara (`standards/`):** [**Mandatory UI/UX & 7-Gate PRD Governance Standard**](standards/09-Mandatory-UI-UX-And-PRD-Governance-Standard.md), [**Responsive UI/UX & Cross-Viewport Standard**](standards/10-Responsive-UI-UX-And-Cross-Viewport-Standard.md), [Standards Index](standards/README.md), [Custom Table Pagination](standards/custom-table-pagination.md), [Table Standard](standards/05-Table-Standard.md), [Smooth Page Transition](standards/06-Smooth-Page-Transition-PRD.md), [Progressive Shimmer & Query Performance](standards/07-Progressive-Shimmer-And-Admin-Performance-PRD.md).

### 10. Operasional & API (`operations/` & `api/`)
- [Configuration Management](operations/configuration.md) | [Deployment Overview](operations/deployment-overview.md) | [Queue Management](operations/queue-management.md)
- [Scheduling](operations/scheduling.md) | [Backup & Recovery](operations/backup-recovery.md) | [Monitoring & Diagnostics](operations/monitoring.md)
- [API Architecture](api/README.md) | [API Endpoints Catalog](api/endpoints.md)

### 11. Analisis Produk & Roadmap (`roadmap/`)
- [Current State & Architecture Maturity (20 Aspects)](roadmap/current-state.md)
- [Feature Gap Analysis](roadmap/feature-gap-analysis.md)
- [Advanced Feature Proposals](roadmap/feature-proposals.md)
- [Prioritization Matrix (`P0`–`P3`)](roadmap/prioritization.md)
- [Product Evolution Roadmap](roadmap/product-roadmap.md)

### 12. Laporan Audit & Arsip (`audit/` & `archive/`)
- [Final Executive Audit Report](audit/audit-summary.md) — Laporan ringkas 12 poin + baseline & completion checklist.
- [Repository Inventory](audit/repository-inventory.md) | [Technology Inventory](audit/technology-inventory.md) | [Feature Inventory Summary](audit/feature-inventory.md) | [Module Inventory Summary](audit/module-inventory.md)
- [UI/UX Engineering Standards & AI Agent Rule Governance Audit](audit/ui-ux-standards-and-agent-governance-audit.md) — Audit forensik rules, halaman, 68 modal, SweetAlert2, ToastMagic, 101 `<select>` + tombol Clear `X`, dan 98 komponen reusable.
- [Responsive UI/UX Audit & Cross-Viewport QA Report](audit/responsive-ui-ux-audit-and-viewport-qa.md) — Inventaris 219 route, audit 31 kategori komponen bersama, optimasi mobile/lintas-viewport, matriks QA 61 halaman × 8 Core Viewports (`488/488` PASS) + extended/boundary/landscape/zoom, serta bukti visual Before/After.
- [Documentation Forensic Audit & Reconstruction Report](audit/documentation-audit.md)
- [Documentation Validation Report](audit/documentation-validation.md)
- [Audit Limitations](audit/audit-limitations.md)
- [Archive Index (384 Legacy Files Preserved)](archive/README.md)
