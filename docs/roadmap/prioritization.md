# Feature & Remediation Prioritization Matrix (Phase 14)

## 1. Definisi Tingkat Prioritas
- **P0 — Critical:** Wajib ditangani segera karena berdampak langsung pada keamanan kritikal, integritas data, atau kegagalan fungsional/produksi.
- **P1 — High:** Sangat penting untuk memperkuat fondasi arsitektur, konsistensi platform, performa, testing, dan kesiapan operasional.
- **P2 — Medium:** Memberikan peningkatan nilai produk dan efisiensi tim yang signifikan, tidak memblokir stabilitas inti.
- **P3 — Low:** Peningkatan tambahan atau kapabilitas lanjutan selektif setelah fondasi matang.

---

## 2. Matriks Prioritas Terkonsolidasi

| Proposal / Item | Priority | Value | Complexity | Dependencies | Rationale |
| :--- | :---: | :---: | :---: | :--- | :--- |
| **IAM & API Privilege Escalation Hotfixes** (`SEC-C01`..`C04`, `SEC-H01`, `SEC-H13`) | **P0** | Sangat Tinggi | Rendah | None | Menutup eskalasi langsung ke `SUPER-ADMIN` & IDOR profil user pada kode produksi saat ini. |
| **Livewire Arbitrary Execution, `setProperty` & SSRF Hotfixes** (`SEC-C06`..`C08`) | **P0** | Sangat Tinggi | Rendah–Sedang | `UrlSafetyValidator` | Menutup eksekusi method internal, bypass `#[Locked]`, dan SSRF+cookie exfiltration di `PageDinamisForm`. |
| **Private Disk Isolation, `trustProxies`, API Notif/Settings & Vendor Route Lockdown** (`SEC-C05`, `C09`..`C11`, `H11`, `M02`) | **P0** | Sangat Tinggi | Rendah | Config/infra CIDR | Menghentikan eksposur file publik, spoofing Firewall, DoS/delete notifikasi global, dump `web_settings`, serta 41 route vendor terbuka (`/waku/*`, `/api/mapping/*`). |
| **Production CSP Compatibility Fix** (`SEC-C12`: `livewire.csp_safe`, 55 inline `on*`, `ToastMagic` nonce) | **P0** | Sangat Tinggi | Sedang | Vite build + browser check | Tanpa ini, UI interaktif & tombol Logout patah total di `APP_ENV=production`. |
| **Framework & Dependency CVE Patching + Seeder/Script Safety Guards** (`laravel/framework >=13.44.1`, `npm`, `DatabaseSeeder`, `UsersSeeder`, `fix-perms-laravel.sh`) | **P0** | Sangat Tinggi | Rendah–Sedang | Test suite verification | Menutup 43 Composer + 19 NPM advisories dan mencegah penghapusan data/sandi `'password'` di produksi. |
| **18 Confirmed Runtime Bugs & Bulk/Filter Security Fixes** (`ScanStorageOrphansJob`, `UserActivityLogPage`, `TableUserList`, `BackupDatabaseJob`, `NotificationOrchestrator` retry, `WithBulkAction` fail-closed + no-`pluck`, `TableFilterService` allowlist, `LogFailedLogin`, WAF) | **P0–P1** | Sangat Tinggi | Sedang | Core Test Suite | Memastikan seluruh fitur yang diklaim *Implemented* benar-benar berfungsi aman di runtime. |
| **Auth & Security Policy Enforcement Parity** (`MustVerifyEmail`, `ensure.has.set.profile` di `/system/*`, `UserActivity` di `web`, OTP oracle, 8 kebijakan `SecurityPolicyEnforcer`) | **P1** | Tinggi | Sedang | Hotfix P0 | Menghilangkan *false sense of security* dan menutup bypass ganti sandi/verifikasi email. |
| **REST API `/api/v1` Reconstruction + OpenAPI + 100% API/Policy Security Tests** (`GAP-005`, `PROP-DX-02`) | **P1** | Tinggi | Sedang–Tinggi | Auth/IAM P0 fixes | Memperbaiki seluruh controller API yang rusak SQL & menutup blind spot 0% pengujian API + 11 Policy. |
| **Database Integrity, PG Auto-Partitioning, FK Indexes & Table Pruning** (`PROP-OPS-01`, `GAP-011`) | **P1** | Tinggi | Sedang | Audit HMAC fix (`SEC-H09/H10`) | Mencegah rot partisi audit PG, pembengkakan 6 tabel tanpa batas, dan full scan PostgreSQL. |
| **Modular Monolith Consolidation & Dead Code Purge** (hapus 14 orphan model, 4 duplikat stack, `AuditableModel` boundary, `PlatformExtensionsServiceProvider` boot fix, hapus 12 paket unused) | **P1** | Tinggi | Sedang–Tinggi | Test coverage P1 | Mengembalikan kebersihan arsitektur 4 lapisan & menurunkan biaya perawatan jangka panjang. |
| **Frontend Rationalization & Performance Uplift** (hapus Trezo & library mati, matikan global `wire:poll.15s`, tuntaskan `WithProgressiveDeferredLoad`, optimasi 4 titik OOM & `highestRoleLevel()`) | **P1** | Tinggi | Sedang | CSP P0 fix | Memangkas payload awal ~7,5 MB menjadi `< 1 MB`, menghilangkan beban polling DB konstan, dan mencegah OOM. |
| **DevOps Foundation & `platform:doctor` + Provisioning Sync** (`.git`/CI/Docker/`pint.json`, `.env.example` lengkap, sync 10 vs 11 ext, random Reverb secret, `Storage::fake()` di 7 test) | **P1** | Tinggi | Sedang | None | Menjadikan platform benar-benar reproducible & siap CI/CD untuk proyek turunan. |
| **Complete Polymorphic Workflow Engine (`app/Extensions/Workflow/`)** (`PROP-BIZ-01`) | **P1–P2** | Sangat Tinggi | Tinggi | Modular Consolidation P1 | Memenuhi janji arsitektur `WorkflowSubjectContract` & kebutuhan persetujuan berjenjang enterprise. |
| **Incomplete Core UI Polish** (User Suspend UI, Self-Service Access Request `PROP-ADMIN-01`, Create Role UI, Short URL Admin UI, `HasDataScope` integration) | **P2** | Sedang–Tinggi | Sedang | IAM P0 fixes | Menutup kesenjangan UX administrasi tanpa membangun subsistem baru. |
| **Modular Dashboard Widget Runtime (`DashboardWidgetRegistry`)** (`PROP-CORE-03`) | **P2** | Sedang–Tinggi | Sedang | `WebAnalyticsVisit` fix | Memecah God class `DashboardService` (1.666L) dan menghapus angka mock SLA. |
| **External Observability Pack** (JSON Logs, Prometheus `/metrics`, Alert Webhooks — `PROP-OPS-02`) | **P2** | Tinggi | Rendah–Sedang | `CorrelationContextMiddleware` | Mengintegrasikan xProject ke ekosistem SRE perusahaan (Grafana/Loki/Slack/PagerDuty). |
| **Global Command Palette (`Ctrl+K`) & Unified User Preferences / Locale Switcher** (`PROP-CORE-01`, `PROP-CORE-02`) | **P2** | Sedang | Rendah–Sedang | DB indexes P1 | Meningkatkan produktivitas pengguna & kesiapan multi-bahasa `id`/`en`. |
| **Module Scaffolding CLI (`make:platform-module`) & Factory Expansion** (`PROP-DX-01`) | **P2** | Sedang–Tinggi | Rendah | Coding standards | Mempercepat pembangunan modul di `app/Modules/` secara konsisten & aman. |
| **Outbound Webhook Manager & Event Delivery Engine** (`PROP-INT-01`) | **P2** | Tinggi | Sedang | `UrlSafetyValidator`, Queue P1 | Mengubah xProject menjadi platform yang mudah terintegrasi secara event-driven. |
| **Announcement Center & Declarative Report Builder** (`PROP-ADMIN-02`, `PROP-BIZ-03`) | **P2** | Sedang | Sedang | `StreamingXlsxWriter`, `HtmlNoticeSanitizer` | Menambah kapabilitas bisnis reusable bernilai tinggi tanpa mengubah Core. |
| **Unified Document Generation Pipeline (PDF/DOCX + Numbering + Signature)** (`PROP-BIZ-02`) | **P3** | Sedang–Tinggi | Sedang–Tinggi | `document_numbering`, `digital_signature`, harden `dompdf` | Bernilai tinggi untuk proyek surat/dokumen resmi; opsional bila proyek hanya web/API. |
| **Optional Enterprise SSO / OIDC Extension (`ext-sso-oidc`)** (`PROP-INT-02`) | **P3** | Sedang–Tinggi | Sedang | Auth P1 fixes | Tetap di luar Core (`DEC-12`), diaktifkan hanya untuk proyek korporasi yang butuh Entra/Keycloak. |
| **Opt-In AI Diagnostics & Schema/Docs Assistant** (`PROP-AI-01`, `PROP-AI-02`) | **P3** | Sedang | Sedang–Tinggi | PII Redactor, Audit P1, Opt-in gate | Hanya layak dibangun setelah fondasi deterministik & tata kelola PII benar-benar matang. |

---

## 3. Dokumen Terkait
- [Feature Gap Analysis](feature-gap-analysis.md)
- [Advanced Feature Proposals](feature-proposals.md)
- [Product Evolution Roadmap](product-roadmap.md)
