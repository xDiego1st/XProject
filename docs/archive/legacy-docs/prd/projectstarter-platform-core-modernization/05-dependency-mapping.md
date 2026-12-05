# 05 — Cross-Module Dependency Mapping & Decoupling Analysis

**Status:** `Current State` Coupling Audit vs `Target State` Directed Acyclic Graph (DAG)

---

## 1. Masalah Ketergantungan Aktual (`Current State` Anti-Patterns)

Hasil reverse engineering pada `ProjectStarter` dan `SIDAK` menemukan **6 pelanggaran batas modul (*boundary violations*) dan *circular coupling*** yang harus diputus:

```mermaid
flowchart TD
    subgraph CURRENT_ANTI_PATTERNS["Current State: Pelanggaran Coupling & Circular Dependency"]
        USR["Core: User Model & WithTableFilter"] <-->|"Coupling Dua Arah!<br/>nik, kecamatan, pd_asal"| WIL["Domain: Pekanbaru Wilayah & OPD"]
        JOB["Core: WithJobProgress & RecoveryService"] -->|"Hardcoded Inject!"| OPD["Domain: OpdScopeResolver & OpdSyncRun"]
        IMP["Core: GenericImportEngine"] -->|"Constructor Inject!"| REG["Domain: IntelligentRegionResolver (Kab 480)"]
        FRM["Core: DinamisForm & FormAnswer (839 LOC)"] <-->|"God Model & Bypass WorkflowService!"| SRV["Domain: SurveyLifecycle, KkAnggota, MapBlock, LLTT Septic Tank"]
        AUTH["Core: LoginResponse, LogoutResponse, login.blade"] -->|"RouteNotFound jika dihapus!"| PUB["Public Template: public.home & public.faq"]
        STOR["Core: StorageService Orphan Scanner"] -->|"SQL Query ke tabel terhapus!"| LLTT["Dead Legacy: lltt_assignments / invoices"]
    end
```

### Rincian Ketergantungan Bermasalah yang Ditemukan:
1. **Circular Coupling `User` ↔ `Wilayah / OPD / FormAnswer`**:
   - Model inti `User` memiliki kolom dan relasi langsung ke `Kecamatan`, `Kelurahan`, `OpdScopeResolverService`, `SpatialAuthorizationService`, dan `FormAnswer`, sementara modul-modul tersebut bergantung kembali pada `User` dan `AuthorizationService`.
2. **Injeksi Domain Langsung ke Infrastruktur Antrean (`WithJobProgress` → `OpdScopeResolverService`)**:
   - Di `SIDAK`, trait generik pelacak job latar belakang dan `SchedulerTaskRecoveryService` mengimpor langsung kelas domain `App\Services\Opd\*` dan `OpdSyncRun`.
3. **Injeksi Domain Wilayah ke Mesin Impor Generik (`ValidationAndDeduplicationEngine` → `IntelligentRegionResolver`)**:
   - Mesin impor tabel generik memuat kode kabupaten `480` (Pekanbaru) dan pemekaran kecamatan Tampan secara langsung di konstruktor.
4. **Bypass Mesin Workflow oleh Form & Survey (`FormController` → `SurveyLifecycleService`)**:
   - Alih-alih memanggil `WorkflowService` secara polimorfik/event-driven, controller formulir memanggil langsung alur Kelurahan/Kecamatan milik survei SIDAK.
5. **Ketergantungan Tersembunyi Auth & Admin pada Folder `Public`**:
   - `LoginResponse`, `LogoutResponse`, `RestrictDashboardForUserRole`, dan `auth/login.blade.php` bergantung pada rute `public.home`/`public.faq.index`; `layouts/base.blade.php` dan `map-picker-v2` bergantung pada `public/front-assets/maplibre*`.
6. **Duplikasi & Ketergantungan Silang Tabel Audit**:
   - Modul IAM menulis ke `iam_audit_logs`, Security menulis ke `security_events` & `iam_login_history`, Model menulis ke `advanced_audit_logs`, dan Livewire menulis ke `user_activity_logs` tanpa skema korelasi terpusat.

---

## 2. Peta Hierarki Fungsional Modul Platform (`Target State`)

Berdasarkan hasil audit dan dekopel arsitektur, berikut struktur hierarki kapabilitas target untuk `ProjectStarter v2.0`:

```text
ProjectStarter Platform Core v2.0
│
├── 1. Foundation & Presentation Shell
│   ├── Minimalist Neutral Authentication Layout (Login, Register [opt], Forgot/OTP, 2FA)
│   ├── Admin Platform Shell (DashLite + Dual-Theme 5 Quad-Ancestor + Shimmer System)
│   ├── Declarative Sidebar Engine, Bundled Deferred Counters & Smart Navigation Confirmation
│   └── Modular Data Table Suite (Toolbar, Filter, Gmail Cross-Page Selection, Custom Pagination)
│
├── 2. Identity, Access & Governance (IAM Center)
│   ├── Neutral User Lifecycle & Fail-Closed Profile Media
│   ├── Unified Single-Engine RBAC (0–100 Level Scale: SUPER-ADMIN, ADMIN, MANAGER, USER)
│   ├── Live Role-Permission Matrix & Role-Menu/Route Matrix
│   ├── Expiring User Permission Overrides (Allow / Deny)
│   ├── Runtime Feature Flags & Rollout Targets (Versioned Cache)
│   └── Access Simulator (Deterministic Trace Evaluation)
│
├── 3. Unified Audit & User Activity Ledger
│   ├── Correlation Context Middleware (UUID per Request / Job / Command)
│   ├── Central AuditPiiRedactor (Secrets, Tokens, Passwords, Sensitive Envelopes)
│   ├── Queued Append-Only Monthly Partitioned Ledger (system_audit_logs + Partition HMAC)
│   ├── Unified Admin Audit Explorer & Self-Service My Activity Timeline
│   └── Automated Encrypted Partition Archival & Retention
│
├── 4. Security Center & Data Protection
│   ├── Runtime-Enforced Security Policies (Password, 2FA, Session, Lockout)
│   ├── Dual Brute-Force Defense (Per-Account Lockout + Per-IP Firewall Blocklist)
│   ├── Active Session Inventory & Authorized Device Revocation
│   ├── Nonce-Based CSP Header Engine & Truncated Violation Collector
│   └── Optional EncryptedFieldService (AES-256-GCM + HMAC-SHA-256 Blind Index Keyring)
│
├── 5. System Center & Async Task Infrastructure
│   ├── System Overview & Cross-Platform Real Health Probes (/up, /up/ready)
│   ├── Environment-Aware Application Settings (Bulk Memoized WebSettings) & Guarded Maintenance Mode
│   ├── Scheduler Task V.1.0 (TrackedJob, Cooperative Cancel, PID Recovery, Global Task Dock)
│   ├── Dynamic Multi-Queue Monitor (Redis SCAN / DB Queue) & Allowlisted Scheduler Monitor
│   ├── Driver-Abstracted Database Monitor (Snapshots, Slow Queries, Read-Only EXPLAIN Sandbox)
│   └── Spatie-Backed Encrypted Backup Center & Safe Tail Log Viewer
│
├── 6. Cloud Storage Center & Private Media Vault
│   ├── Flysystem Storage Driver Abstraction (Local Private/Public, S3/MinIO/R2, Google Drive)
│   ├── Hardened OAuth2 State & Auto-Refreshing Token Lifecycle
│   ├── RegisteredFileManifestRegistry (Zero False-Positive Orphan/Quarantine Scanner)
│   └── Policy-Guarded Private Media Delivery via Temporary Signed URLs
│
├── 7. Multi-Channel Notification Engine
│   ├── NotificationOrchestrator (Idempotency Key, DB::afterCommit, Rate & Retry Control)
│   ├── Pluggable Channel Drivers (InApp, Mail, WhatsApp Gateway, Reverb Real-Time Broadcast)
│   ├── Unified Multi-Channel Notification Templates & User Channel Preferences
│   └── [Extension] Scheduled Broadcast Campaigns & Pluggable Audience Segments
│
└── 8. Configurable Application Engines (Extensions)
    ├── Dynamic Form Engine v2 (Immutable Form Versions, Non-Destructive Builder, 18+ Fields, Rules, Conditions, DB Drafts)
    ├── Generic Polymorphic Workflow & Approval Engine (Statuses, Role/Scope Transitions, History, Events)
    ├── Generic Spreadsheet Import Engine (Streaming Reader, Auto-Mapping, Staging, Pluggable Lookup Reconciler)
    ├── High-Scale Streaming Export Engine (StreamingXlsxWriter + Formula Sanitizer)
    └── Enterprise Utilities (Service Catalog, Organization Scope, Letter Numbering, Raster Private TTD, Scoped API Keys, Async Visitor & ShortURL)
```

---

## 3. Diagram Ketergantungan Antar-Modul Target (Strict Layered DAG)

Arsitektur target menerapkan aturan ketergantungan **satu arah dari atas ke bawah** (*acyclic*). Lapisan bawah dilarang keras mengimpor kelas dari lapisan di atasnya; komunikasi balik wajib melalui **PHP Interfaces (*Contracts*)** atau **Laravel Domain Events**.

```mermaid
flowchart TB
    subgraph L4["Layer 4: Application Business Modules (Dibangun oleh Aplikasi Turunan)"]
        BIZ["Custom Public Website / Portal / Modul Bisnis Spesifik"]
    end

    subgraph L3["Layer 3: Configurable Platform Extensions (app/Extensions/*)"]
        DFM["Dynamic Form Engine v2<br/>(Forms, Versions, Submissions)"]
        WFL["Configurable Workflow Engine<br/>(Transitions, Approvals)"]
        IMP["Generic Import & Streaming Export"]
        UTL["Org Scope / Letter Format / TTD / Service Catalog / Campaigns"]
    end

    subgraph L2["Layer 2: Platform Operational Services (app/Platform/*)"]
        SYS["System Center, DB Monitor & Backup"]
        SEC["Security Center, Firewall & EncryptedField"]
        STO["Cloud Storage & Private Media Vault"]
        NOT["Notification Orchestrator<br/>(InApp, Mail, WA, Reverb)"]
    end

    subgraph L1["Layer 1: Platform Kernel Foundation (app/Platform/Core/*)"]
        IAM["Auth, Neutral Users, Unified IAM & Feature Flags"]
        AUD["Unified Audit Ledger & Correlation ID"]
        TSK["Scheduler Task V.1.0 (TrackedJob & Queue Registry)"]
        CFG["Typed WebSettings, Sidebar/SmartNav & Modular UI/Shimmer"]
    end

    BIZ --> L3
    BIZ --> L2
    BIZ --> L1

    DFM --> WFL
    DFM --> STO
    DFM --> NOT
    WFL --> NOT
    IMP --> STO
    IMP --> TSK
    UTL --> IAM
    UTL --> AUD

    SYS --> TSK
    SYS --> STO
    SYS --> NOT
    SYS --> AUD
    SEC --> IAM
    SEC --> AUD
    STO --> TSK
    STO --> AUD
    NOT --> TSK
    NOT --> IAM
    NOT --> AUD

    IAM --> AUD
    TSK --> AUD
    CFG --> IAM
```

---

## 4. Aturan Penegakan Batas Ketergantungan (*Dependency Governance Rules*)

1. **Zero Upward Import Rule**:
   - Kelas di `Layer 1` dan `Layer 2` (`Platform Core`) **tidak boleh** memiliki pernyataan `use App\Modules\...` atau `use App\Extensions\...`.
   - Contoh nyata perbaikan: Ketika job di `SchedulerTaskRecoveryService` (`Layer 1`) mendeteksi proses mati, ia tidak lagi memanggil `OpdSyncRun` secara langsung, melainkan memancarkan `SchedulerTaskInterrupted($taskToken, $jobClass, $metadata)` yang dapat didengarkan oleh modul mana pun di `Layer 3` atau `Layer 4`.
2. **Registry / Inversion-of-Control Pattern untuk Ekstensi**:
   - **Orphan File Scanner (`StorageService`)**: Modul bisnis mendaftarkan kolom file mereka melalui `RegisteredFileManifestRegistry::register(...)` di Service Provider modul masing-masing.
   - **Sidebar Counter (`SidebarCounterBadge`)**: Modul mendaftarkan resolver angka badge melalui `SidebarCounterRegistry::register('key', CounterResolver::class)` tanpa mengotori kode sidebar inti.
   - **Import Engine (`ImportAdapterRegistry`)**: Modul mendaftarkan adapter entitas (`UserImportAdapter` di Core; adapter bisnis di `Layer 4`) dan opsional `LookupReconciliationInterface`.
3. **Database Foreign Key Isolation**:
   - Tabel di `Layer 1–2` (`users`, `roles`, `system_audit_logs`, `notifications`, `notification_deliveries`) **dilarang** memiliki kolom *foreign key* spesifik modul bisnis (seperti `kecamatan_id`, `opd_id`, atau `survey_id`). Hubungan lintas modul wajib menggunakan referensi polimorfik (`subject_type`, `subject_id`) atau tabel pivot milik modul di lapisan atas.
