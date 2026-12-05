# 07 — System Architecture, Module Contracts & Integration Blueprint

**Status:** `Target State` Architecture Design

---

## 1. Evaluasi & Pemilihan Pola Arsitektur Target

Sebelum menetapkan arsitektur target, empat kandidat pendekatan dievaluasi terhadap kondisi aktual `ProjectStarter` (Laravel 13 + Livewire 4) dan kebutuhan pemeliharaan jangka panjang:

| Pendekatan Arsitektur | Kelebihan | Kekurangan | Rekomendasi |
|---|---|---|---|
| **1. Flat Traditional Laravel (`Current State`)** | Sederhana di awal, seluruh kelas langsung di `app/Models`, `app/Services`, `app/Livewire`. | Batas antara *Platform Core*, *Extensions*, dan *Business Logic* kabur; memicu *God Model* (`FormAnswer` 839 baris) dan kebocoran kode bisnis ke service inti. | **Tidak Direkomendasikan** |
| **2. Multi-Repo Composer Packages** | Isolasi versi paling ketat antar-modul. | Terlalu kompleks (*overengineered*): setiap perubahan UI Blade/Livewire/migrasi membutuhkan rilis/sinkronisasi banyak repositori Composer. | **Tidak Direkomendasikan saat ini** |
| **3. External Third-Party Module Loader (`nwidart/laravel-modules`)** | Memisahkan folder `Modules/*` lengkap dengan route/view masing-masing. | Menambah dependensi pihak ketiga non-standar, memperumit resolusi komponen Livewire 4 & Vite asset bundling. | **Tidak Direkomendasikan** |
| **4. Domain-Separated Modular Monolith (Native PSR-4 Laravel)** | Satu repositori tunggal yang mudah di-deploy, **tetapi** memisahkan namespace secara tegas (`App\Platform\*`, `App\Extensions\*`, `App\Modules\*`) dengan kontrak antarmuka & *Service Provider* modular; mudah diekstrak ke paket internal di masa depan bila dibutuhkan. | Membutuhkan disiplin aturan arsitektur (mudah dijaga otomatis dengan tes arsitektur statis di CI). | **DIREKOMENDASIKAN (`Target State`)** |

---

## 2. Struktur Direktori Target (`ProjectStarter v2.0`)

Pendekatan ini mempertahankan konvensi standar Laravel 13 untuk direktori root (`config/`, `database/`, `resources/`, `routes/`, `tests/`), sekaligus memisahkan logika aplikasi di dalam `app/` menjadi tiga zona dengan batas tanggung jawab yang jernih:

```text
app/
├── Platform/                         # LAYER 1 & 2: GENERIC PLATFORM CORE (Selalu Aktif, Bebas Bisnis)
│   ├── Contracts/                    # Interface lintas modul (PlatformModule, SidebarContributor, FileManifest, dll.)
│   ├── Auth/                         # AuthenticateAttemptGuard, OtpChallengeService, Responses, Actions
│   ├── Iam/                          # UnifiedAuthorizationService, FeatureFlagService, Role/Permission/Override
│   ├── Audit/                        # UnifiedAuditLogger, AuditPiiRedactor, CorrelationContextMiddleware
│   ├── Security/                     # FirewallService, SecurityPolicyEnforcer, CspNonceService, EncryptedFieldService
│   ├── System/                       # SystemHealthService, MaintenanceService, DatabaseInspector/*, Backup/*
│   ├── TaskQueue/                    # TrackedJob, JobProgress, QueueRegistryService, SchedulerTaskRecoveryService
│   ├── Storage/                      # CloudStorageManager, Drivers/{Local,S3,GoogleDrive}, RegisteredFileManifestRegistry
│   ├── Notification/                 # NotificationOrchestrator, Channels/{InApp,Mail,WhatsApp,Broadcast}, TemplateRenderer
│   ├── Settings/                     # TypedWebSettingsRepository, SidebarService, SmartNavigationService
│   └── UI/                           # Traits/{WithCustomPagination,WithBulkAction,WithTableFilter,WithProgressiveDeferredLoad}
│
├── Extensions/                       # LAYER 3: CONFIGURABLE PLATFORM EXTENSIONS (2-Tier: config/platform.php + FeatureFlags)
│   ├── DynamicForms/                 # Standalone /system/forms, SchemaVersioner, Hybrid Submission Store, ConditionalEvaluator
│   ├── Workflow/                     # Polymorphic WorkflowService, TransitionGuard, WorkflowEventDispatcher
│   ├── ServiceCatalog/               # Clean Optional ServiceCatalog (tanpa kolom tarif SELARAS)
│   ├── ImportExport/                 # GenericImportEngine, ImportAdapterRegistry, StreamingXlsxWriter, FormulaSanitizer
│   ├── Campaigns/                    # CampaignService, AudienceBuilder, NotificationAudienceExtensionInterface
│   ├── OrganizationScope/            # OrganizationTreeService, HasDataScope (Fail-Closed)
│   ├── DocumentNumbering/            # LetterNumberService & LetterFormat
│   ├── DigitalSignature/             # SignatureService (Private Raster Vault) & AccessKeyManagement
│   └── VisitorAndShortUrl/           # Optional Async VisitorAnalytics (non-Livewire) & ShortUrlService
│
├── Modules/                          # LAYER 4: APPLICATION BUSINESS MODULES (Kosong di Starter; diisi Proyek Turunan!)
│   └── .gitkeep                      # Contoh di proyek turunan: Modules/Kepegawaian, Modules/Perizinan, Modules/Publik
│
├── Livewire/                         # Komponen Livewire terkelompok rapi:
│   ├── Auth/
│   ├── Admin/                        # Dashboard, Users, Profile
│   ├── Platform/                     # System/*, Security/*, Iam/*, Storage/*, Audit/*, Notifications/*, Settings/*
│   ├── Extensions/                   # DynamicForms/*, Import/*, LetterFormat/*, Signature/*
│   └── Modules/                      # Komponen Livewire bisnis aplikasi turunan
│
└── Providers/
    ├── AppServiceProvider.php
    ├── PlatformCoreServiceProvider.php
    └── PlatformExtensionsServiceProvider.php
```

> [!NOTE]
> **Prinsip Transisi Bertahap:** Pemindahan kelas dari struktur lama `App\Services\*` / `App\Models\*` ke `App\Platform\*` & `App\Extensions\*` dilakukan pada `Phase 1–7` sambil memperbarui `composer.json` PSR-4 dan menjaga *class alias* sementara bila diperlukan selama transisi pengujian.

---

## 3. Diagram Arsitektur Sistem Target

```mermaid
flowchart TB
    subgraph CLIENTS["Presentation & Access Channels"]
        AUTH_UI["Minimalist Auth UI<br/>(layouts/guest + Vite Auth Bundle)"]
        ADM_UI["Admin Platform UI<br/>(DashLite + Dual-Theme + Shimmer + Livewire 4)"]
        APP_PUB["Application-Specific Public UI<br/>(Dibangun Mandiri oleh Proyek Turunan)"]
        EXT_API["REST API Clients & Webhooks<br/>(Sanctum Scoped Tokens)"]
    end

    subgraph CORE["Platform Core (app/Platform/*)"]
        MW["Security & Context Pipeline<br/>CheckIpBlacklist -> CorrelationContext -> NonceCSP -> AuthAttemptGuard -> MenuAccess"]
        IAM["Unified IAM & Feature Flags<br/>(0-100 RBAC + Expiring Overrides + Versioned Cache)"]
        SYS["System Center & DB Inspector<br/>(Health, Slow Query, Spatie Backup)"]
        TSK["Scheduler Task V.1.0<br/>(TrackedJob + Global Dock + PID Reconciler)"]
        STO["Cloud Storage & Private Media<br/>(Flysystem: Local / S3 / GDrive + Signed URLs)"]
        NOT["Notification Orchestrator<br/>(InApp / Mail / WhatsApp / Reverb)"]
        AUD["Unified Audit Ledger<br/>(AuditPiiRedactor + Partitioned system_audit_logs)"]
    end

    subgraph EXT["Configurable Extensions (app/Extensions/*)"]
        FRM["Dynamic Form Engine v2<br/>(Immutable Versions + Conditional + Drafts)"]
        WFL["Polymorphic Workflow Engine<br/>(Configurable Statuses & Transitions)"]
        IMP["Generic Import & Streaming Export"]
        UTL["OrgScope · LetterNumber · PrivateTTD · Visitor/ShortURL"]
    end

    subgraph INFRA["Backing Infrastructure"]
        DB[("PostgreSQL (Primary)<br/>MySQL / SQLite Compatible")]
        CACHE[("Redis / Database<br/>Cache & Queue Broker")]
        WS["Laravel Reverb<br/>WebSocket Server"]
        OBJ[("Private Disk / S3 / MinIO / Google Drive")]
    end

    AUTH_UI --> MW
    ADM_UI --> MW
    APP_PUB --> MW
    EXT_API --> MW

    MW --> IAM
    MW --> EXT
    EXT --> CORE
    CORE --> DB
    CORE --> CACHE
    NOT --> WS
    STO --> OBJ
```

---

## 4. Pemisahan Lapisan Presentasi (Bagian 7.4)

```text
Presentation Layer (resources/views & resources/css,js)
│
├── 1. Authentication Presentation (Included in ProjectStarter Core)
│   ├── Layout: resources/views/layouts/guest.blade.php (Minimalis, Netral, Dual-Theme)
│   ├── Views: login, register (kondisional), forgot-password, verify-otp, reset-password, two-factor-challenge, verify-email
│   └── Assets: resources/css/auth.css + resources/js/modules/auth/* (Tanpa ketergantungan template publik)
│
├── 2. Admin Platform Presentation (Included in ProjectStarter Core)
│   ├── Layout: resources/views/layouts/{base,app}.blade.php + partials/{header,sidebar,footer}
│   ├── Reusable UI Kit: resources/views/components/custom/{table,cards,tabs,shimmer,forms,modal,badge,import}/*
│   └── Assets: DashLite core + resources/css/{app,vendor}.css + resources/js/app.js
│
└── 3. Application-Specific Presentation (NOT Pre-Packaged — Bebas Dibuat Proyek Turunan)
    ├── Custom Landing Page / Portal Layanan Publik
    ├── Custom CSS Framework (Tailwind v3/v4 murni, Inertia, atau Blade kustom)
    └── Custom Business Views (resources/views/modules/*)
```

---

## 5. Kontrak Modul (*Module Contracts*) & Konfigurabilitas

Agar *Business Modules* tidak perlu mengetahui detail internal modul platform lain dan sebaliknya, komunikasi lintas modul distandarkan melalui 6 kontrak utama di `App\Platform\Contracts`:

1. **`PlatformExtensionContract`**:
   - Method: `key(): string`, `isEnabled(): bool`, `permissions(): array`, `sidebarItems(): array`, `registerFileManifests(RegisteredFileManifestRegistry $registry): void`, `boot(): void`.
   - Memungkinkan ekstensi (misal `DynamicForms`, `ServiceCatalog`, `DocumentNumbering`) dimatikan cukup lewat `config/platform.php` atau `FeatureFlag`—otomatis menyembunyikan menu sidebar, menonaktifkan rute, dan mengecualikannya dari UI yang tidak relevan.
2. **`RegisteredFileManifestRegistry`**:
   - Setiap modul mendaftarkan callback resolver berkas aktifnya sehingga `StorageCenter` memindai file yatim dengan akurasi 100% tanpa kueri SQL hardcoded ke tabel modul lain.
3. **`SidebarCounterResolverContract`**:
   - Menggantikan query `FormAnswer`/`KkAnggota` hardcoded di `SidebarCounterBadge` dengan resolver terdaftar ber-cache fleksibel (`Cache::flexible`).
4. **`ImportAdapterContract` & `LookupReconciliationContract`**:
   - Modul apa pun dapat memanfaatkan `UniversalImportWizard` 5-langkah cukup dengan mengimplementasikan daftar kolom target, aturan validasi baris, dan strategi `upsert` tanpa menyentuh mesin pembaca XML atau staging.
5. **`WorkflowSubjectContract`**:
   - Antarmuka polimorfik bagi `FormSubmission` maupun entitas bisnis aplikasi turunan (misal `LeaveRequest`, `PermitApplication`) untuk memakai mesin status dan persetujuan `WorkflowService`.
6. ** Pengelolaan Konfigurasi Berlapis (*Safe Configuration Hierarchy*)**:
   - **Layer A — Infrastruktur & Rahasia (`.env` → `config/*.php`)**: Koneksi DB, Redis, APP_KEY, keyring enkripsi, endpoint gateway default. Dilarang diubah dari UI web.
   - **Layer B — Kapabilitas Modul (`config/platform.php` + `iam_feature_flags`)**: Daftar modul aktif (`dynamic_forms`, `service_catalog`, `letter_numbering`, `digital_signature`, `organization_scope`, `campaigns`, `oidc_sso`, `visitor_analytics`), rute redirect beranda, skala role default.
   - **Layer C — Kebijakan & Branding Runtime (`iam_settings` & `web_settings` ber-cache terenkripsi)**: Nama aplikasi, logo light/dark, warna aksen tema, kebijakan sandi/2FA/lockout, template notifikasi, dan koneksi tambahan Cloud Storage.

---

## 6. Arsitektur API, Event & Integrasi (Bagian 13)

`ProjectStarter v2.0` menghindari pembuatan HTTP API yang tidak perlu untuk komunikasi internal dengan membagi jalur komunikasi secara tegas:

| Skenario Integrasi | Mekanisme yang Digunakan | Standar Teknis |
|---|---|---|
| **Interaksi UI Admin / Form di Aplikasi Web** | **Livewire 4 + Internal Domain Services** | Komponen Livewire memanggil *Action / Service class* bertipe ketat (`strict_types=1`), bukan memanggil controller HTTP internal. |
| **Reaksi Lintas Modul (Side-Effects)** | **Laravel Domain Events + Listeners** | Contoh: `WorkflowTransitionExecuted` → didengarkan oleh `SendWorkflowNotificationListener` & `AuditEventSubscriber` (`ShouldQueue` pasca-commit transaksi `afterCommit`). |
| **Pemrosesan Berat (> 500 baris / I/O Eksternal)** | **Queue + `TrackedJob` (Scheduler Task V.1.0)** | Seluruh pengiriman Email/WA, impor/ekspor, backup, dan aksi massal tabel berjalan di antrean latar belakang dengan token progres. |
| **Aplikasi Mobile / Integrasi Sistem Eksternal** | **RESTful HTTP API (`/api/v1/*`) via Laravel Sanctum** | Autentikasi Bearer Token (`personal_access_tokens`) dengan *scoped abilities* (`forms:read`, `forms:submit`, `users:read`), masa berlaku token terkonfigurasi, dan *rate limiting* berlapis. |

### Standar Kontrak REST API (`/api/v1/*`)
- **Versioning**: Seluruh rute API dikelompokkan di bawah prefix `/api/v1/` agar evolusi kontrak di aplikasi turunan tidak memutus klien lama.
- **Envelope Respons Konsisten (`ApiResponse` Helper)**:
  - Sukses: `{ "success": true, "message": "...", "data": {...}, "meta": { "correlation_id": "...", "pagination": {...} } }`
  - Gagal: `{ "success": false, "error": { "code": "VALIDATION_ERROR", "message": "...", "details": {...} }, "meta": { "correlation_id": "..." } }`
- **Webhook Helper Standar (Opsional)**: Menyediakan middleware `VerifyWebhookSignature` berbasis `HMAC-SHA256` (`hash_equals` + *timestamp replay window* 300 detik) siap pakai bila aplikasi turunan membutuhkan endpoint webhook.

---

## 7. Diagram Alur Utama Sistem (*Target Sequence & State Flows*)

### 7.1. Alur Autentikasi & Evaluasi Sesi Terpadu

```mermaid
sequenceDiagram
    actor U as Pengguna
    participant W as Web / API Guard
    participant FW as FirewallService (IP & Rate)
    participant AG as AuthenticateAttemptGuard
    participant IAM as IamSecuritySetting
    participant AUD as UnifiedAuditLogger

    U->>W: Submit Kredensial (Email/Username + Password)
    W->>FW: Cek IP Blocklist & Rate Limiter
    alt IP Diblokir / Rate Limit Terlampaui
        FW-->>U: HTTP 403 / 429
    else Diizinkan
        W->>AG: Verifikasi User, Hash Password, status_account == 1, locked_until
        alt Akun Nonaktif / Terkunci / Sandi Salah
            AG->>FW: Catat Gagal Login (Akun + IP Strike)
            AG->>AUD: Dispatch AUTH.LOGIN_FAILED (Async)
            AG-->>U: Pesan Generik Anti-Enumerasi (HTTP 422)
        else Kredensial Valid
            AG->>IAM: Cek Kebijakan Require 2FA & Single Session
            alt 2FA Aktif / Wajib
                AG-->>U: Tantangan TOTP / Recovery Code
            end
            AG->>AUD: Dispatch AUTH.LOGIN_SUCCESS (Async)
            AG-->>U: Sesi Baru Terbentuk / Sanctum Scoped Token
        end
    end
```

### 7.2. Alur Pengiriman Multi-Kanal `NotificationOrchestrator`

```mermaid
flowchart LR
    EVT["Domain Event<br/>(afterCommit)"] --> ORC["NotificationOrchestrator"]
    ORC --> IDM{"Cek SHA-256<br/>Idempotency Key"}
    IDM -->|Duplikat| SKIP["Lewati Pengiriman"]
    IDM -->|Baru| PREF["Filter User Preferences<br/>(Kecuali Security/OTP)"]
    PREF --> TPL["Render Unified<br/>NotificationTemplate"]
    TPL --> DBN["Simpan In-App &<br/>notification_deliveries"]
    DBN --> Q_REV["Broadcast Reverb<br/>(Private User Channel)"]
    DBN --> Q_MAIL["Queue: MailChannel"]
    DBN --> Q_WA["Queue: WhatsAppChannel"]
```

### 7.3. Alur *Dynamic Form Submission* dengan *Immutable Versioning* & *Workflow*

```mermaid
sequenceDiagram
    actor P as Pemohon / Operator
    participant FB as DynamicFormService
    participant FV as form_versions (Immutable)
    participant ST as Private Media Vault
    participant WF as WorkflowService
    participant EV as Event Bus (Audit & Notification)

    P->>FB: Buka Form (slug)
    FB->>FV: Ambil Latest Published Version Snapshot
    FV-->>P: Render Section, Field & Conditional Logic
    P->>FB: Simpan Draft / Submit Jawaban + File
    FB->>FV: Kompilasi Rules & Bersihkan Hidden Fields sesuai Snapshot vN
    FB->>ST: Validasi MIME & Simpan Lampiran ke Disk Privat
    FB->>FB: Simpan form_submissions (terikat form_version_id = vN)
    alt Submit Final (Bukan Draft)
        FB->>WF: initializeWorkflow(submission) -> Status Initial
        WF->>EV: Pancarkan WorkflowTransitionExecuted (afterCommit)
    end
    FB-->>P: Konfirmasi Sukses + Nomor Referensi
```
