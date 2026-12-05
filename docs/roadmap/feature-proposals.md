# Advanced Feature Discovery & Proposals (Phase 13)

> **Status Global:** Seluruh usulan fitur baru di bawah ini ditandai secara eksplisit sebagai **`PROPOSED — NOT IMPLEMENTED`** kecuali bagian yang secara jelas dinyatakan sudah memiliki fondasi/parsial di xProject. Usulan disaring ketat berdasarkan kompatibilitas terhadap arsitektur 4 lapisan xProject (Laravel 13 + Livewire 4 + Modular Monolith), menghindari kompleksitas semu.

---

## 1. Core Platform (`PROP-CORE`)

### `PROP-CORE-01` — Global Command Palette (`Ctrl+K`) & Unified Entity Search [`PROPOSED — NOT IMPLEMENTED`]
- **Problem Addressed:** Pencarian `Ctrl+K` saat ini hanya menyaring label menu sidebar statis sisi client; admin tidak dapat langsung melompat ke user, form submission, nomor dokumen, audit correlation ID, atau task job.
- **Proposed Solution:** Buat kontrak `GlobalSearchProviderContract` di `app/Platform/Contracts/` dengan komponen Livewire modal ter-debounce yang memanggil provider terdaftar sesuai izin `UnifiedAuthorizationService`.
- **Expected Value:** Tinggi — memangkas waktu navigasi harian administrator dan menjadi standar modern enterprise platform.
- **Technical Complexity:** Rendah–Sedang (memanfaatkan indeks DB & kontrak registry yang sudah ada).
- **Dependencies:** `UnifiedAuthorizationService`, `PlatformCoreServiceProvider`, indeks DB (`GAP-011`).
- **Security Implications:** Setiap provider wajib menerapkan otorisasi/scope `HasDataScope` agar tidak terjadi kebocoran judul/ID entitas antar-role.
- **Operational Cost:** Sangat rendah (tanpa search engine eksternal pada fase awal; dapat ditingkatkan ke Meilisearch/Scout opsional).
- **Architectural Compatibility:** 100% selaras dengan pola Registry IoC xProject.

### `PROP-CORE-02` — Unified User Preferences & Multi-Language Runtime Switcher (`id` / `en`) [`PROPOSED — NOT IMPLEMENTED`]
- **Problem Addressed:** `lang/id/` dan `lang/en/` sudah tersedia tetapi tidak ada mekanisme pengalih bahasa, timezone pengguna, maupun preferensi densitas tabel/tampilan selain notifikasi & tema cookie.
- **Proposed Solution:** Tabel `user_preferences` (atau kolom JSON terstruktur di `users` + middleware `ApplyUserPreferences`) yang mengelola `locale`, `timezone`, `date_format`, `table_density`, dan sinkronisasi `theme`/`skin`.
- **Expected Value:** Sedang–Tinggi untuk adopsi lintas instansi/perusahaan multinasional.
- **Technical Complexity:** Rendah.
- **Dependencies:** Core Settings & Auth.
- **Security Implications:** Validasi allowlist nilai `locale`/`timezone` untuk mencegah path traversal atau invalid timezone exception.
- **Operational Cost:** Sangat rendah.
- **Architectural Compatibility:** Tinggi — menyatukan cookie tema yang selama ini terpecah 3 kunci (`app_theme`, `dashlite_theme`, `trezo_theme`).

### `PROP-CORE-03` — Modular Dashboard Widget Runtime (Mengaktifkan `DashboardWidgetRegistry`) [`PARTIALLY BUILT — ACTIVATION PROPOSED`]
- **Problem Addressed:** `DashboardWidgetContract` & `DashboardWidgetRegistry` sudah terikat di IoC (`PlatformCoreServiceProvider:84`) tetapi 0 widget terdaftar, sementara `DashboardService` (1.666L) masih monolitik & berisi data mock.
- **Proposed Solution:** Dekomposisi `DashboardService` menjadi widget-widget independen (`UserStatsWidget`, `SecurityPostureWidget`, `QueueHealthWidget`, `VisitorTrendWidget`, `FormsActivityWidget`) yang mendaftar lewat `DashboardWidgetRegistry` dan dimuat dengan `#[Lazy]` + shimmer.
- **Expected Value:** Tinggi — memecah God class #2 terbesar & memungkinkan setiap ekstensi menyumbang KPI tanpa menyentuh Core.
- **Technical Complexity:** Sedang.
- **Dependencies:** `DashboardWidgetRegistry`, `WithProgressiveDeferredLoad`, perbaikan `VisitorAnalytics` (`WebAnalyticsVisit`).
- **Security Implications:** Setiap widget wajib mendeklarasikan `requiredPermission()` yang dicek `UnifiedAuthorizationService`.
- **Operational Cost:** Rendah (bahkan menurunkan beban DB lewat lazy loading per widget).
- **Architectural Compatibility:** 100% — mewujudkan desain asli xProject.

---

## 2. Enterprise Administration (`PROP-ADMIN`)

### `PROP-ADMIN-01` — Self-Service Access Request Portal & Dual-Control Approval [`PARTIALLY BUILT — COMPLETION PROPOSED`]
- **Problem Addressed:** Tabel & UI review `iam_access_requests` sudah ada, tetapi pengguna tidak punya antarmuka untuk mengajukan akses (*just-in-time access*) dan tidak ada proteksi *four-eyes / anti-self-approval*.
- **Proposed Solution:** Tambahkan halaman `/account/access-requests` untuk pengajuan akses berjangka waktu (`requested_expires_at`), otomatis mencabut `IamUserOverride` saat kedaluwarsa, serta penegakan mutlak `requester_id !== reviewer_id` & hierarki role.
- **Expected Value:** Tinggi untuk tata kelola kepatuhan ISO 27001 / SOC 2.
- **Technical Complexity:** Rendah–Sedang (tabel & model sudah tersedia).
- **Dependencies:** Hotfix `SEC-C02`, `UnifiedAuthorizationService`.
- **Security Implications:** Kritis — wajib mencegah eskalasi role lebih tinggi dari reviewer & mencegah *self-approval*.
- **Operational Cost:** Sangat rendah.
- **Architectural Compatibility:** 100% langsung melengkapi modul Core IAM.

### `PROP-ADMIN-02` — Scheduled In-App Announcement & Broadcast Banner Center [`PROPOSED — NOT IMPLEMENTED`]
- **Problem Addressed:** Pengumuman saat ini terbatas pada Login Notice modal statis di `web_settings`; tidak ada pengumuman terjadwal berbasis role/unit di dalam aplikasi (mis. jadwal maintenance mendatang).
- **Proposed Solution:** Ekstensi/fitur `announcements` dengan `starts_at`, `ends_at`, `severity` (`info`/`warning`/`critical`), target role/org-unit, status *dismissible*, dan audit log.
- **Expected Value:** Sedang — meningkatkan komunikasi operasional admin ke seluruh pengguna.
- **Technical Complexity:** Rendah.
- **Dependencies:** Core Settings/UI, `HtmlNoticeSanitizer`, Core IAM.
- **Security Implications:** Wajib sanitasi HTML lewat `HtmlNoticeSanitizer` (anti-XSS).
- **Operational Cost:** Sangat rendah (di-cache 5 menit).
- **Architectural Compatibility:** Tinggi.

### `PROP-ADMIN-03` — Login Attempt & Security Analytics Dashboard (Real Telemetry) [`PARTIALLY BUILT — ENHANCEMENT PROPOSED`]
- **Problem Addressed:** `SecurityCenter` sudah memiliki daftar IP terblokir, akun terkunci, & sesi aktif, tetapi belum memiliki agregasi tren percobaan gagal login, peta anomali brute-force dari `system_audit_logs`, dan enforcement nyata 8 kebijakan `SecurityPolicyEnforcer`.
- **Proposed Solution:** Alihkan `LogSuccessfulLogin`/`LogFailedLogin`/`LogLogout` ke `STREAM_AUTH`, perbaiki `LogFailedLogin` auto-block IP (`SEC-H06`), tegakkan kebijakan 2FA/session timeout/IP whitelist nyata (`SEC-H08`), dan tampilkan metrik autentikasi real-time di `SecurityCenter`.
- **Expected Value:** Sangat tinggi — menutup *false sense of security*.
- **Technical Complexity:** Sedang.
- **Dependencies:** Core Security Center, Core Audit Ledger.
- **Security Implications:** Positif langsung terhadap pertahanan brute-force & account takeover.
- **Operational Cost:** Rendah.
- **Architectural Compatibility:** Tinggi.

---

## 3. Infrastructure & Operations (`PROP-OPS`)

### `PROP-OPS-01` — Automated PostgreSQL Partition Manager & Table Retention Governance [`PROPOSED — NOT IMPLEMENTED`]
- **Problem Addressed:** `system_audit_logs` akan tumpah ke `_default` mulai bulan kedua; 6 tabel high-growth (`db_monitor_snapshots`, `db_slow_query_logs`, `password_reset_otps`, `notification_deliveries`, `import_staging_rows`, `web_analytics_visits`) tumbuh tanpa batas.
- **Proposed Solution:** Command terjadwal `audit:ensure-partitions` (membuat partisi `N+3` bulan ke depan otomatis di PG) + pendaftaran `MassPrunable` terpadu dengan retensi dapat dikonfigurasi di `config/platform.php`.
- **Expected Value:** Sangat tinggi — mencegah degradasi produksi jangka panjang.
- **Technical Complexity:** Rendah–Sedang.
- **Dependencies:** `routes/console.php`, PostgreSQL driver detection.
- **Security Implications:** DDL partisi berjalan di CLI/cron dengan hak terbatas; tidak terekspos ke web.
- **Operational Cost:** Mengurangi biaya penyimpanan DB secara langsung.
- **Architectural Compatibility:** 100% melengkapi `DEC-04` & `DEC-08`.

### `PROP-OPS-02` — External Observability Pack (Structured JSON Logs, Prometheus `/metrics`, Alert Webhooks) [`PROPOSED — NOT IMPLEMENTED`]
- **Problem Addressed:** Observabilitas xProject kuat di dalam dashboard admin, tetapi belum terhubung ke stack SRE eksternal (Grafana/Prometheus, Loki/ELK, Slack/PagerDuty/Teams).
- **Proposed Solution:** Channel log JSON terstruktur (menyertakan `correlation_id`, `actor_id`, `stream`), endpoint `/metrics` (terproteksi token/IP internal) untuk antrean/HTTP/DB pool, serta kanal webhook keluar pada `AnomalyAlertService`.
- **Expected Value:** Tinggi untuk operasional enterprise 24/7.
- **Technical Complexity:** Rendah–Sedang.
- **Dependencies:** `CorrelationContextMiddleware`, `AnomalyAlertService`, `UrlSafetyValidator`.
- **Security Implications:** Endpoint `/metrics` wajib dibatasi token/jaringan privat agar tidak membocorkan metrik internal; webhook wajib lolos `UrlSafetyValidator`.
- **Operational Cost:** Sangat rendah di aplikasi (stack monitoring dimiliki tim infra).
- **Architectural Compatibility:** Sangat tinggi.

---

## 4. Business Engines (`PROP-BIZ`)

### `PROP-BIZ-01` — Complete Polymorphic Workflow & Approval Engine (`app/Extensions/Workflow/`) [`PROPOSED — NOT IMPLEMENTED (SCHEMA/CONTRACT STUB ONLY)`]
- **Problem Addressed:** Sudah dijanjikan di `README.md`/`scripts/`, sudah punya 5 tabel migrasi & `WorkflowSubjectContract`, dan sudah diantisipasi oleh `DynamicForms` — namun belum dibangun sama sekali.
- **Proposed Solution:** Bangun penuh `WorkflowExtension` (`PlatformExtensionContract`), 5 model Eloquent, `WorkflowEngineService` (transisi transaksional, guard permission/role, mandatory note untuk rejection, SLA timer, event `WorkflowTransitioned` -> `NotificationOrchestrator` & `UnifiedAuditLogger` `STREAM_WORKFLOW`), serta UI Studio Definisi Workflow.
- **Expected Value:** Sangat tinggi — menjadi tulang punggung persetujuan berjenjang di hampir semua aplikasi bisnis.
- **Technical Complexity:** Tinggi.
- **Dependencies:** `config/platform.php`, `WorkflowSubjectContract`, `UnifiedAuthorizationService`, `UnifiedAuditLogger`, `NotificationOrchestrator`.
- **Security Implications:** Setiap transisi wajib diverifikasi role/permission/org-scope di backend (anti-bypass state machine).
- **Operational Cost:** Rendah–Sedang (query terindeks pada `workflow_states`).
- **Architectural Compatibility:** 100% — memang telah dipersiapkan arsitekturnya sejak awal.

### `PROP-BIZ-02` — Unified Document Generation & E-Sign Pipeline (PDF/DOCX + Numbering + Signature) [`PROPOSED — NOT IMPLEMENTED`]
- **Problem Addressed:** `barryvdh/laravel-dompdf` & `phpoffice/phpword` terpasang tetapi 0 integrasi; `document_numbering` & `digital_signature` berdiri sendiri tanpa mesin cetak dokumen resmi.
- **Proposed Solution:** Ekstensi opsional `document_generation` yang mengikat template HTML/DOCX ter-sanitasi + `LetterNumberService` + `SignatureService` + QR verification code + penyimpanan otomatis ke Private Media Vault secara asinkron (`TrackedJob`). *(Hardening wajib: `dompdf.enable_remote = false`, `enable_javascript = false`.)*
- **Expected Value:** Tinggi bagi instansi pemerintahan/korporasi (surat keputusan, sertifikat, berita acara, invoice).
- **Technical Complexity:** Sedang–Tinggi.
- **Dependencies:** `document_numbering`, `digital_signature`, `Core Storage`, `Core Task Queue`.
- **Security Implications:** Tinggi — template HTML-to-PDF rentan SSRF/LFI jika `enable_remote` atau `chroot` tidak dikunci ketat.
- **Operational Cost:** Sedang (CPU/RAM worker saat render PDF — wajib di antrean terpisah `exports`).
- **Architectural Compatibility:** Tinggi (menghubungkan ekstensi yang sudah ada).

### `PROP-BIZ-03` — Reusable Declarative Report Builder & Scheduled Reports [`PROPOSED — NOT IMPLEMENTED`]
- **Problem Addressed:** Pelaporan baru terbatas pada statistik dasar `FormReportingService`; proyek turunan sering membutuhkan laporan lintas modul dengan filter tersimpan dan ekspor XLSX/CSV terjadwal.
- **Proposed Solution:** Kontrak `ReportSourceContract` di `app/Platform/Contracts/` + UI Saved Reports + eksekusi asinkron memanfaatkan `StreamingXlsxWriter` + `FormulaInjectionSanitizer` + pengiriman tautan unduhan terproteksi via `NotificationOrchestrator`.
- **Expected Value:** Sedang–Tinggi.
- **Technical Complexity:** Sedang.
- **Dependencies:** `import_export` (`StreamingXlsxWriter`), `Core Task Queue`, `EncryptedFieldService::canExport()`.
- **Security Implications:** Wajib hormati `HasDataScope` & `security.sensitive.export` agar laporan tidak membocorkan data sensitif/lintas unit.
- **Operational Cost:** Rendah (memakai streaming `O(1)`).
- **Architectural Compatibility:** Tinggi.

---

## 5. Developer Experience (`PROP-DX`)

### `PROP-DX-01` — Module & Extension Scaffolding CLI (`make:platform-extension`, `make:platform-module`) [`PROPOSED — NOT IMPLEMENTED`]
- **Problem Addressed:** Membuat ekstensi/modul baru sesuai aturan 4 lapisan (kontrak, migrasi, policy, manifest, Livewire deferred shimmer, factory, feature test) membutuhkan banyak boilerplate manual yang rawan menyimpang dari standar.
- **Proposed Solution:** Perintah Artisan generator yang menghasilkan kerangka siap jalan lengkap dengan `PlatformExtensionContract`, Policy fail-closed, migrasi multi-driver, Livewire `WithProgressiveDeferredLoad`, Factory, dan skeleton test.
- **Expected Value:** Tinggi — menjaga konsistensi arsitektur antar developer/tim.
- **Technical Complexity:** Rendah.
- **Dependencies:** `app/Platform/Contracts/`, `app/Modules/`.
- **Security Implications:** Positif — menanamkan pola aman (`#[Locked]`, `Gate::authorize`, `PathJail`) sejak scaffolding.
- **Operational Cost:** Nol di runtime produksi (dev tooling).
- **Architectural Compatibility:** 100%.

### `PROP-DX-02` — OpenAPI 3.1 Auto-Generated API Docs & System Integrity Checker (`platform:doctor`) [`PROPOSED — NOT IMPLEMENTED`]
- **Problem Addressed:** 35 endpoint API belum memiliki spesifikasi OpenAPI/Swagger, dan ketidaksinkronan konfigurasi (seperti `livewire.csp_safe=false`, `BACKUP_DISK=private`, `CACHE_DRIVER`, missing `AUDIT_HMAC_SECRET`, disk public misconfig) baru terdeteksi lewat audit manual.
- **Proposed Solution:** (a) Generasi spesifikasi OpenAPI 3.1 tervalidasi untuk `/api/v1/*`; (b) Command `php artisan platform:doctor` yang secara otomatis mengaudit kesehatan konfigurasi produksi, boundary imports (`Platform` -> `Extensions`), partisi PG, izin direktori, dan keberadaan secret wajib di CI/deploy!
- **Expected Value:** Sangat tinggi — mencegah regresi konfigurasi produksi berulang.
- **Technical Complexity:** Rendah–Sedang.
- **Dependencies:** Rekonstruksi API `/api/v1/*`, `config/*`.
- **Security Implications:** UI dokumentasi API wajib nonaktif di produksi atau dilindungi auth/IAM; `platform:doctor` tidak boleh mencetak nilai secret.
- **Operational Cost:** Nol di runtime.
- **Architectural Compatibility:** 100%.

---

## 6. Integration Platform (`PROP-INT`)

### `PROP-INT-01` — Outbound Webhook Manager & Event Delivery Engine [`PROPOSED — NOT IMPLEMENTED`]
- **Problem Addressed:** xProject memiliki inbound API key (`api_access_keys`), tetapi tidak memiliki mekanisme outbound event webhook untuk memberi tahu sistem eksternal (ERP, billing, data warehouse) ketika event bisnis terjadi.
- **Proposed Solution:** Ekstensi `webhooks` (`webhook_endpoints`, `webhook_deliveries`) dengan penandatanganan payload `HMAC-SHA-256` (`X-Webhook-Signature`), validasi URL ketat `UrlSafetyValidator::isSafeExternalUrl()`, retry *exponential backoff*, circuit breaker, dan UI log delivery + replay manual.
- **Expected Value:** Tinggi untuk skenario ekosistem multi-aplikasi enterprise.
- **Technical Complexity:** Sedang.
- **Dependencies:** `UrlSafetyValidator`, `Core Task Queue`, `EncryptedFieldService` (untuk signing secret), `Core Audit Ledger`.
- **Security Implications:** Tinggi — wajib proteksi SSRF (termasuk DNS pinning/validasi redirect) dan simpan webhook secret terenkripsi.
- **Operational Cost:** Rendah–Sedang (worker antrean dedicated `webhooks`).
- **Architectural Compatibility:** Sangat tinggi.

### `PROP-INT-02` — Optional Enterprise SSO / OIDC Extension (`ext-sso-oidc`) [`PROPOSED — NOT IMPLEMENTED`]
- **Problem Addressed:** Core Auth sengaja bebas SSO (`DEC-12`), namun klien korporasi/instansi besar sering mewajibkan login via Keycloak, Microsoft Entra ID, atau Google Workspace.
- **Proposed Solution:** Ekstensi **opsional** (`EXT_SSO_OIDC_ENABLED=false` default) di `app/Extensions/SsoOidc/` menggunakan OIDC standar dengan pemetaan klaim grup -> role IAM dan fallback login lokal untuk break-glass `SUPER-ADMIN`.
- **Expected Value:** Tinggi untuk adopsi enterprise besar, tanpa membebani Core.
- **Technical Complexity:** Sedang.
- **Dependencies:** Core Auth (`AuthenticateAttemptGuard`), Core IAM, `EncryptedFieldService` (client secret).
- **Security Implications:** Kritis — wajib validasi `state`, `nonce`, PKCE, issuer/audience JWT, dan melarang auto-provisioning ke `SUPER-ADMIN`.
- **Operational Cost:** Rendah.
- **Architectural Compatibility:** Tinggi (selaras `DEC-05` & tidak melanggar `DEC-12` karena di luar Core dan default mati).

---

## 7. AI Capabilities (`PROP-AI` — Evaluasi Kritis & Selektif)

> **Prinsip Evaluasi (`DEC-13` & Phase 13.7):** xProject secara sadar menghapus fitur AI lama (`DEC-13`) untuk menjaga Core tetap ramping dan deterministik. AI **TIDAK BOLEH** dipaksakan ke dalam Core Platform. Jika dibutuhkan di masa depan (Stage 5), seluruh kapabilitas AI wajib bersifat **ekstensi opt-in (`EXT_AI_*_ENABLED=false` default)**, memiliki batas biaya token ketat, melewati redaksi PII (`AuditPiiRedactor`), dan tidak pernah mengeksekusi mutasi destruktif secara otonom.

| Proposal ID | Kapabilitas AI yang Dievaluasi | Verdict Evaluasi | Rasional Jujur |
| :--- | :--- | :---: | :--- |
| **`PROP-AI-01`** | **AI-Assisted Log/Audit/Slow-Query Diagnostics & Natural Language Audit Filter** [`PROPOSED — NOT IMPLEMENTED`] | **Layak Dipertimbangkan (Stage 5 Opt-In)** | Memberikan nilai operasional nyata: menerjemahkan pertanyaan admin (*"tampilkan gagal login dari IP asing 24 jam terakhir"*) menjadi query terstruktur ber-allowlist (read-only) atau meringkas pola lonjakan error log yang sudah diredaksi PII-nya oleh `AuditPiiRedactor`/`DatabasePiiSanitizer`. **Risiko:** kebocoran PII ke LLM eksternal (wajib *redaction-first* + dukungan model lokal/self-hosted) & biaya API. |
| **`PROP-AI-02`** | **AI Documentation & Dynamic Form Schema Assistant** [`PROPOSED — NOT IMPLEMENTED`] | **Layak Dipertimbangkan (Stage 5 Opt-In)** | Membantu developer mencari jawaban dari `docs/` atau membuat draf JSON skema `DynamicForms` dari deskripsi teks (tetap ditinjau & divalidasi oleh `FormSchemaService` sebelum publish). Kompleksitas rendah dan 0 dampak langsung ke data produksi. |
| **`PROP-AI-03`** | **Autonomous AI Admin / AI Workflow Automation** [`NOT RECOMMENDED AT THIS STAGE`] | **Tidak Direkomendasikan Sekarang** | Risiko keamanan (prompt injection -> eskalasi privilege/mutasi tak diinginkan), ketidakpastian deterministik, biaya operasional, dan beban audit kepatuhan jauh melampaui manfaatnya dibandingkan membangun Workflow Engine deterministik (`PROP-BIZ-01`) terlebih dahulu. |

---

## 8. Dokumen Terkait
- [Feature Gap Analysis](feature-gap-analysis.md)
- [Prioritization Matrix](prioritization.md)
- [Product Evolution Roadmap](product-roadmap.md)
