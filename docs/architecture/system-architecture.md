# System Architecture — Arsitektur Sistem xProject

## 1. Tujuan & Ruang Lingkup
Dokumen ini memetakan arsitektur aktual **xProject** berdasarkan struktur kode sumber nyata (`580` file PHP di `app/`, `213` route aktif, `270` Blade view, `16` migrasi), menjelaskan hubungan antara desain target 4 lapisan dengan lapisan legacy yang masih berkoeksistensi.

---

## 2. Topologi Arsitektur 4 Lapisan (+ Koeksistensi Legacy)

Secara desain (`README.md`, `config/platform.php`, `PlatformCoreServiceProvider`, `PlatformExtensionsServiceProvider`), xProject menggunakan pola **Domain-Separated Modular Monolith** 4 lapisan, namun secara faktual di codebase terdapat pula lapisan presentasi/adaptasi dan lapisan legacy yang berjalan berdampingan:

```mermaid
flowchart TB
    subgraph Clients["Client & Entry Channels"]
        Web["Browser Admin & Auth - Livewire 4 + Alpine + Bootstrap/DashLite + Echo"]
        API["REST API Clients - Sanctum PAT & Static Token"]
        CLI["Artisan CLI, Cron & Queue Workers - 15 Commands, 10 Scheduled, 9 Priority Queues"]
    end

    subgraph Edge["Bootstrap & Security Perimeter (bootstrap/app.php)"]
        MW["CorrelationContext -> SecurityHeaders/CSP -> IP Firewall -> Auth/IAM/Menu/Feature"]
    end

    subgraph Presentation["Presentation Layer"]
        LW["app/Livewire/ (90 Components) - Platform, Extensions, System, Page, Data, Modals"]
        CTRL["app/Http/Controllers/ (20 Controllers) - Api, Auth, CloudStorage, Media, Download, Health"]
    end

    subgraph Layer34["Layer 3 & 4: Configurable Extensions & Business Modules"]
        EXT["app/Extensions/ (10 Active Extensions) - DynamicForms, ServiceCatalog, ImportExport, Campaigns, - OrgScope, DocNumbering, DigitalSignature, ApiKeys, Visitor/ShortUrl"]
        MOD["app/Modules/ (Empty .gitkeep) - Ruang Modul Bisnis Turunan"]
    end

    subgraph Layer2["Layer 2: Platform IoC Contracts & Registries"]
        CTR["app/Platform/Contracts/ (16 Interfaces & Registries) - PlatformExtension, FileManifest, StorageProvider, - NotificationChannel, DbInspector, ImportAdapter, etc."]
    end

    subgraph Layer1["Layer 1: Platform Core (app/Platform/ ~125 files)"]
        CORE["Auth | IAM | Audit | Security | System Ops - TaskQueue | Storage | Notification | Settings | Support | UI Traits"]
    end

    subgraph Legacy["Coexisting Legacy & Shared Layers"]
        LEG["app/Services/ (44 files: shims + standalone) - app/Models/ (54 files: active + 19 proxies + 14 orphans) - app/Traits/ & app/Jobs/"]
    end

    subgraph Infra["Data & Infrastructure"]
        DB[("RDBMS: PostgreSQL / MySQL / SQLite - 72 Tables (67 active + 5 unmounted workflow)")]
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
16 interface dan registry IoC untuk memutus coupling antara Core dan Extension (lihat analisis lengkap di [Module Architecture](module-architecture.md)).

### Layer 3 — Configurable Extensions (`app/Extensions/`)
10 ekstensi aktif terdaftar di `config/platform.php:59-100` (berada di 9 direktori fisik karena `VisitorAnalyticsExtension` dan `ShortUrlExtension` berbagi `app/Extensions/VisitorAndShortUrl/`). Setiap ekstensi mengimplementasikan `PlatformExtensionContract`, memiliki migrasi kondisional di `database/migrations/extensions/<key>/`, dan dikendalikan secara 2-lapis (`EXT_<KEY>_ENABLED` + `iam_feature_flags`).

### Layer 4 — Downstream Business Modules (`app/Modules/`)
Sengaja kosong (hanya `.gitkeep`) sebagai ruang bersih tempat tim produk membangun modul bisnis spesifik aplikasi turunan.

### Lapisan Koeksistensi (`app/Services/`, `app/Models/`, `app/Traits/`, `app/Livewire/`)
Hasil migrasi bertahap dari struktur Laravel tradisional ke `app/Platform/*`:
- **50 file *compatibility shim*** (kelas tipis yang mewarisi kelas di `App\Platform\*`).
- **Layanan aktif yang belum dipindahkan ke `Platform`:** `StorageService` (1.811L), `DashboardService` (1.666L), `TableFilterService`, `SecurityCenterService`, `QueueMonitorService`, `NotificationCenterService`, `SystemSettingService`, `VisitorService`, `AccessKeyService`, `DeviceService`, `WaNotificationService`.
- **4 implementasi duplikat nyata** (bukan shim): `GoogleDriveProvider`, `CloudStorageManager`, `UploadBackupToCloudJob`, `IamSimulatorService`.

---

## 4. Arsitektur Frontend & Real-Time
- **Server-Driven Reactive UI:** 90 komponen Livewire 4 (`58` routed page components) menggunakan layout admin utama `resources/views/layouts/base.blade.php` dengan `@persist('sidebar')`, `@persist('scheduler-task-dock')`, `@persist('smart-nav-modal')`, dan `wire:navigate` (83 tautan).
- **Komponen UI Kanonis (`resources/views/components/custom/`):** suite tabel modular, tab scrollable, badge status, metric card, shimmer, import wizard 5 langkah, dan pagination kanonis (`layouts.pagination-custom`).
- **Real-Time Channel:** `resources/js/bootstrap.js` menginisialisasi `window.Echo` untuk Reverb/Pusher; dikonsumsi oleh `NotificationComponent` pada channel privat `App.Models.User.{id}` dan `user.{id}` (diotorisasi di `routes/channels.php`).
- **Utang Arsitektur Frontend:** `vendor.css` (1,7 MB) menggabungkan **DashLite + Trezo** secara bersamaan di atas `app.css` (Tailwind v3), ditambah 30 tag `<script>` lokal (5,30 MB) dan 11.710 baris inline CSS/JS di Blade.

---

## 5. Dokumen Terkait
- [Modular Monolith Assessment](modular-monolith.md)
- [Application Lifecycle](application-lifecycle.md)
- [Module Architecture](module-architecture.md)
- [Dependency Map](dependency-map.md)
