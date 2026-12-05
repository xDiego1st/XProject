# System Architecture — Arsitektur Sistem xProject

## 1. Tujuan & Ruang Lingkup
Dokumen ini memetakan arsitektur aktual **xProject (`ProjectStarter v2.1`)** berdasarkan struktur kode sumber nyata (`627` file PHP di `app/`, `216` route aktif, `252` Blade view, `30` migrasi), menjelaskan hubungan antara desain target 4 lapisan dengan lapisan kompatibilitas yang dipertahankan.

---

## 2. Topologi Arsitektur 4 Lapisan (+ Koeksistensi Legacy)

Secara desain (`README.md`, `config/platform.php`, `PlatformCoreServiceProvider`, `PlatformExtensionsServiceProvider`), xProject menggunakan pola **Domain-Separated Modular Monolith** 4 lapisan, namun secara faktual di codebase terdapat pula lapisan presentasi/adaptasi dan lapisan legacy yang berjalan berdampingan:

```mermaid
flowchart TB
    subgraph Clients["Client & Entry Channels"]
        Web["Browser Admin & Auth - Livewire 4 + Alpine + Bootstrap/DashLite + Echo"]
        API["REST API Clients - Sanctum PAT & Static Token"]
        CLI["Artisan CLI, Cron & Queue Workers - 20 Commands, 14 Scheduled, 9 Priority Queues"]
    end

    subgraph Edge["Bootstrap & Security Perimeter (bootstrap/app.php)"]
        MW["CorrelationContext -> SecurityHeaders/CSP -> IP Firewall -> Auth/IAM/Menu/Feature"]
    end

    subgraph Presentation["Presentation Layer"]
        LW["app/Livewire/ (92 Components) - Platform, Extensions, System, Page, Data, Modals"]
        CTRL["app/Http/Controllers/ (22 Controllers) - Api, Auth, CloudStorage, Media, Download, Health, Observability"]
    end

    subgraph Layer34["Layer 3 & 4: Configurable Extensions & Business Modules"]
        EXT["app/Extensions/ (16 Registered Extensions: 14 default + 2 opt-in) - DynamicForms, Workflow, ServiceCatalog, ImportExport, Campaigns, - OrgScope, DocNumbering, DigitalSignature, ApiKeys, Visitor/ShortUrl, - Webhooks, DocumentGeneration, Reporting, SsoOidc, AiAssistant"]
        MOD["app/Modules/ (Empty .gitkeep) - Ruang Modul Bisnis Turunan"]
    end

    subgraph Layer2["Layer 2: Platform IoC Contracts & Registries"]
        CTR["app/Platform/Contracts/ (19 Interfaces & Registries) - PlatformExtension, FileManifest, StorageProvider, - NotificationChannel, DbInspector, ImportAdapter, WorkflowSubject, etc."]
    end

    subgraph Layer1["Layer 1: Platform Core (app/Platform/ ~125 files)"]
        CORE["Auth | IAM | Audit | Security | System Ops - TaskQueue | Storage | Notification | Settings | Support | UI Traits"]
    end

    subgraph Legacy["Coexisting Legacy & Shared Layers"]
        LEG["app/Services/ (44 files: shims + standalone) - app/Models/ (54 files: active + 19 proxies + 14 orphans) - app/Traits/ & app/Jobs/"]
    end

    subgraph Infra["Data & Infrastructure"]
        DB[("RDBMS: PostgreSQL / MySQL / SQLite - 83 Tables across 30 Migrations")]
        STOR["Storage Vault & Cloud - Local Private/Public, S3/MinIO/R2, Google Drive"]
        RT["Cache / Queue / Reverb WebSocket / WAKU WA / SMTP"]
    end

    Web --> Edge
    API --> Edge
    CLI --> Layer1
    Edge --> Presentation
    Presentation --> Layer34
    Presentation --> Layer1
    Presentation --> Legacy
    Layer34 --> Layer2
    Layer34 --> Layer1
    Layer1 --> Layer2
    Layer1 -. "4 legacy imports + Models" .-> Legacy
    Layer1 --> Infra
    Layer34 --> Infra
    Legacy --> Infra
```

---

## 3. Tanggung Jawab Setiap Lapisan

### Layer 1 — Platform Core (`app/Platform/`)
Menyediakan fondasi lintas-domain yang selalu aktif pada setiap instalasi:
- `Auth/` (11 file): guard login (`AuthenticateAttemptGuard`), OTP lintas kanal (`OtpChallengeService`), invalidasi sesi (`AuthSessionInvalidator`), toggle fitur auth (`AuthFeatureService`).
- `Iam/` (23 file): mesin otorisasi 6-tahap (`UnifiedAuthorizationService`), cache terversi (`IamCacheManager`), `FeatureFlagService`, `IamSimulatorService`, `SudoModeService`, middleware akses menu/route/feature.
- `Audit/` (9 file): `UnifiedAuditLogger`, `SystemAuditLog` (append-only HMAC-SHA-256), `AuditPiiRedactor`, `AuditIntegrityVerifier`, `AuditArchiveService`, `CorrelationContextMiddleware`.
- `Security/` (6 file): `FirewallService`, `SecurityPolicyEnforcer`, `CspNonceService`, `EncryptedFieldService` (AES-256-GCM + blind index), `UrlSafetyValidator`, `SessionInventoryService` (tidak terpakai).
- `System/` (14 file): `SystemHealthService`, `DatabaseMonitorService` + 3 driver (`Postgres`, `MySql`, `Sqlite`) + `DatabaseQueryAstValidator` + `DatabasePiiSanitizer`, `BackupService`, `MaintenanceService`, `LogTailViewerService`, `SchedulerAllowlistService`.
- `TaskQueue/` (11 file): Scheduler Task V.1.0 (`TrackedJob`, `JobProgress`, `WithJobProgress`, `AbortIfTaskCancelled`, `SchedulerTaskRecoveryService`, `AnomalyAlertService`, `QueueRegistryService`).
- `Storage/` (7 file): `CloudStorageManager`, `StorageFilesystemBridge`, 3 provider (`Local`, `S3Compatible`, `GoogleDrive`), `PathJail`, `DefaultFileScanner` (belum dipanggil).
- `Notification/` (9 file): `NotificationOrchestrator`, 4 kanal (`InApp`, `Mail`, `WhatsApp`/WAKU, `Broadcast`/Reverb), `TemplateRenderer`, `UserPreferenceResolver`, `DispatchNotificationDeliveryJob`.
- `Settings/` (8 file): `TypedWebSettingsRepository`, `WebSettings`, `RasterImageUploadService`, `SidebarService`, `SmartNavigationService`, `SidebarCounterBootstrap` + 2 resolver.
- `Support/` (1 file): `ErrorExperienceCatalog` (katalog error zero-DB untuk 15 status HTTP).
- `UI/Traits/` (5 file): `WithCustomPagination`, `WithBulkAction`, `WithTableFilter`, `WithProgressiveDeferredLoad`, `HasShimmerPlaceholder` (0 pemanggil).

### Layer 2 — Contracts & Registries (`app/Platform/Contracts/`)
19 interface dan registry IoC untuk memutus coupling antara Core dan Extension — 100% aktif (lihat analisis lengkap di [Module Architecture](module-architecture.md)).

### Layer 3 — Configurable Extensions (`app/Extensions/`)
16 ekstensi terdaftar di `config/platform.php:65-131` (14 default-aktif + 2 opt-in ketat `sso_oidc` dan `ai_assistant`, berada di 15 direktori fisik karena `VisitorAnalyticsExtension` dan `ShortUrlExtension` berbagi `app/Extensions/VisitorAndShortUrl/`). Setiap ekstensi mengimplementasikan `PlatformExtensionContract`, memiliki migrasi kondisional di `database/migrations/extensions/<key>/`, dan dikendalikan secara 2-lapis (`EXT_<KEY>_ENABLED` + `iam_feature_flags`).

### Layer 4 — Downstream Business Modules (`app/Modules/`)
Sengaja kosong (hanya `.gitkeep`) sebagai ruang bersih tempat tim produk membangun modul bisnis spesifik aplikasi turunan.

### Lapisan Koeksistensi (`app/Services/`, `app/Models/`, `app/Traits/`, `app/Livewire/`)
Hasil migrasi bertahap dari struktur Laravel tradisional ke `app/Platform/*`:
- **50 file *compatibility shim*** (kelas tipis yang mewarisi kelas di `App\Platform\*`).
- **Layanan aktif yang belum dipindahkan ke `Platform`:** `StorageService` (1.811L), `DashboardService` (1.666L), `TableFilterService`, `SecurityCenterService`, `QueueMonitorService`, `NotificationCenterService`, `SystemSettingService`, `VisitorService`, `AccessKeyService`, `DeviceService`, `WaNotificationService`.
- **4 implementasi duplikat nyata** (bukan shim): `GoogleDriveProvider`, `CloudStorageManager`, `UploadBackupToCloudJob`, `IamSimulatorService`.

---

## 4. Arsitektur Frontend & Real-Time
- **Server-Driven Reactive UI:** 92 komponen Livewire 4 (`app/Livewire/`) menggunakan layout admin utama `resources/views/layouts/base.blade.php` dengan `@persist('sidebar')`, `@persist('scheduler-task-dock')`, `@persist('smart-nav-modal')`, dan `wire:navigate`.
- **Komponen UI Kanonis (`resources/views/components/custom/`):** suite tabel modular, tab scrollable, badge status, metric card, shimmer, import wizard 5 langkah, `FormBuilderEditor` terpadu, dan pagination kanonis (`layouts.pagination-custom`).
- **Real-Time Channel:** `resources/js/bootstrap.js` menginisialisasi `window.Echo` untuk Reverb/Pusher; dikonsumsi oleh `NotificationComponent` pada channel privat `App.Models.User.{id}` dan `user.{id}` (diotorisasi di `routes/channels.php`).
- **Bundel Frontend Teroptimasi (Pasca M8):** Vite `v8.4.1` menghasilkan `public/build/assets/` berukuran **`3.64 MB` (`3,818,523` bytes)** (`26` file total termasuk font) dengan `vendor-*.css` **`1,246.44 kB`** (`gzip: 195.90 kB`, bebas Trezo & `themify-icons`), `app-*.css` **`245.46 kB`** (`gzip: 38.18 kB`), `app-*.js` **`205.93 kB`** (`gzip: 55.59 kB`), dan `/login` terisolasi menggunakan `auth-*.css` (`15.97 kB`) tanpa memuat `vendor.css`.

---

## 5. Dokumen Terkait
- [Modular Monolith Assessment](modular-monolith.md)
- [Application Lifecycle](application-lifecycle.md)
- [Module Architecture](module-architecture.md)
- [Dependency Map](dependency-map.md)
