# Module Architecture — Ekstensi 2-Lapis & Kontrak IoC

## 1. Tujuan & Ruang Lingkup
Dokumen ini membedah mekanisme modularitas **xProject (`ProjectStarter v2.1`)**: bagaimana **16 ekstensi** didaftarkan dan dikendalikan melalui **Kontrol Ekstensi 2-Lapis (`DEC-05`)**, bagaimana `PlatformExtensionsServiceProvider` mem-boot setiap ekstensi (dengan pemisahan Tier-1 boot vs Tier-2 request rollout), serta katalog lengkap seluruh **19 Kontrak & Registri IoC aktif** di `app/Platform/Contracts/`.

---

## 2. Kontrol Ekstensi 2-Lapis (*Two-Tier Extension Control*)

```mermaid
flowchart TD
    ENV[".env: EXT_<KEY>_ENABLED=true|false"]
    T1{"Tier 1: config/platform.php - extensions.<key>.enabled"}
    MIG["Load Migrations - database/migrations/extensions/<key>/"]
    BOOT["PlatformExtensionsServiceProvider::bootRegisteredExtensions() - Merge Permissions, Sidebar, File Manifests, Policies"]
    T2{"Tier 2: DB iam_feature_flags - module.<key> + Role/User Targets + Rollout %"}
    REQ["Route Middleware feature:module.<key> - + SidebarService::canShow()"]
    OFF["Disabled (404 / Hidden / Skipped)"]

    ENV --> T1
    T1 -- "false" --> OFF
    T1 -- "true" --> MIG
    T1 -- "true" --> BOOT
    BOOT --> T2
    T2 -- "false" --> OFF
    T2 -- "true" --> REQ
```

### Detail Implementasi Terverifikasi (Pasca Stage 2–5)
1. **Tier 1 (Deploy-Time — `config/platform.php`)**:
   - Mendaftarkan **16 ekstensi**: **14 default-aktif** (`dynamic_forms`, `service_catalog`, `import_export`, `campaigns`, `organization_scope`, `document_numbering`, `digital_signature`, `api_access_keys`, `visitor_analytics`, `short_urls`, `workflow`, `webhooks`, `document_generation`, `reporting`) dan **2 opt-in ketat (`false` default)** (`sso_oidc` per `DEC-12`, `ai_assistant` per `DEC-13`).
   - `PlatformExtensionsServiceProvider::loadExtensionMigrations()` memuat migrasi untuk setiap kunci yang terdaftar dan aktif di `config/platform.php`.
2. **Tier 2 (Runtime — `App\Platform\Iam\FeatureFlagService`)**:
   - Menyediakan kontrol dinamis via tabel `iam_feature_flags` & `iam_feature_flag_targets` (jadwal `starts_at`/`ends_at`, override per user, override per role, `conditions`, dan persentase rollout deterministik berbasis `crc32`).
   - Ditegakkan pada rute lewat middleware `feature:module.<key>` (`FeatureFlagMiddleware`) dan pada sidebar lewat `SidebarService::canShow()`.
3. **Pemisahan Boot Tier-1 vs Runtime Tier-2 (Diperbaiki di Stage 2):**
   - `PlatformExtensionsServiceProvider::bootRegisteredExtensions()` hanya memeriksa Tier-1 config saat boot agar registrasi Policy, layanan, widget, search provider, dan file manifest selalu tersedia bagi *targeted rollout* per-user/per-role pada runtime request.

---

## 3. Anatomi `PlatformExtensionContract`

Setiap ekstensi wajib mengimplementasikan `app/Platform/Contracts/PlatformExtensionContract.php`:

| Method Kontrak | Tanggung Jawab | Konsumen Utama |
| :--- | :--- | :--- |
| `key(): string` | Kunci unik ekstensi yang cocok dengan `config/platform.php` | `PlatformExtensionsServiceProvider` |
| `featureFlagKey(): string` | Kunci feature flag Tier 2 (`module.<key>`) | `FeatureFlagService`, `SidebarService` |
| `isEnabled(): bool` | Evaluasi status aktif ekstensi (Tier 1 + Tier 2) | `PlatformExtensionsServiceProvider` |
| `permissions(): array` | Deklarasi daftar permission yang dimiliki ekstensi | `PlatformExtensionsServiceProvider::permissions()` |
| `sidebarItems(): array` | Deklarasi item menu fallback jika belum dikonfigurasi di `config/sidebar.php` | `SidebarService::getConfiguredMenuItems()` |
| `registerFileManifests(RegisteredFileManifestRegistry $registry): void` | Mendaftarkan callback pengumpul path berkas aktif agar terlindungi dari orphan quarantine | `StorageService::getRegisteredDatabaseFiles()` |
| `boot(): void` | Mendaftarkan Eloquent Policy, singleton layanan, adapter, atau tipe field | `PlatformExtensionsServiceProvider` |

---

## 4. Katalog Lengkap 19 Kontrak & Registri IoC (`app/Platform/Contracts/` — 100% Active)

| # | File Kontrak / Registri | Implementasi / Pendaftar | Konsumen Aktual | Status |
| :---: | :--- | :--- | :--- | :--- |
| 1 | `PlatformExtensionContract.php` | 16 kelas `*Extension` di `app/Extensions/*` | `PlatformExtensionsServiceProvider` | **Active** |
| 2 | `RegisteredFileManifestRegistry.php` | Core manifests + ekstensi (`DynamicForms`, `DocumentGeneration`, `Reporting`, dll.) | `StorageService::getRegisteredDatabaseFiles()`, `scanUnusedTemplateAssets()` | **Active** |
| 3 | `SidebarCounterRegistry.php` | Diisi secara lazy oleh `SidebarCounterBootstrap::ensureRegistered()` | `SidebarCounterBadge::computeCount()` | **Active** |
| 4 | `SidebarCounterResolverContract.php` | `UserCounterResolver`, `GenericModelCounterResolver` | `SidebarCounterRegistry` | **Active** |
| 5 | `StorageProviderContract.php` | `LocalStorageProvider`, `S3CompatibleProvider`, `GoogleDriveProvider` | `CloudStorageManager`, `StorageFilesystemBridge` | **Active** |
| 6 | `NotificationChannelContract.php` | `InAppChannel`, `MailChannel`, `WhatsAppChannel`, `BroadcastChannel` | `NotificationOrchestrator` | **Active** |
| 7 | `DatabaseInspectorDriverContract.php` | `PostgresInspectorDriver`, `MySqlInspectorDriver`, `SqliteInspectorDriver` | `DatabaseMonitorService::resolveDriver()` | **Active** |
| 8 | `CustomFieldTypeContract.php` | `AbstractCoreFieldType` (21 field types di `DynamicForms`) | `CoreFieldCatalog`, `FormValidationCompiler`, `FormBuilderEditor` (`FormBuilder`, `ServiceSchemaBuilder`) | **Active** |
| 9 | `CustomFieldTypeRegistry.php` | `CoreFieldCatalog::registerAll()` | `FormValidationCompiler`, `FormBuilderEditor` (`FormBuilder`, `ServiceSchemaBuilder`) | **Active** |
| 10 | `ImportAdapterContract.php` | `AbstractImportAdapter`, `UserImportAdapter` | `ImportAdapterRegistry`, `PrepareImportStagingJob`, `ExecuteGenericImportJob` | **Active** |
| 11 | `WorkflowSubjectContract.php` | `FormSubmission` (`app/Extensions/DynamicForms/Models/FormSubmission.php`) | `WorkflowEngineService`, `ServiceStatusManager` (SOP builder), & `FormSubmissions` (transisi approval) | **Active (Stage 4 + SOP Consolidation)** |
| 12 | `FileScannerContract.php` | `DefaultFileScanner` (`PlatformCoreServiceProvider`) | `FormHelper` & alur upload media aman | **Active (Stage 1)** |
| 13 | `DashboardWidgetContract.php` | 4 Core Widgets (`UserStats`, `SecurityPosture`, `QueueHealth`, `AuditOverview`) + 2 Extension Widgets (`FormsActivity`, `VisitorTrend`) | `DashboardWidgetRegistry`, `Dashboard` | **Active (Stage 3)** |
| 14 | `DashboardWidgetRegistry.php` | Singleton di `PlatformCoreServiceProvider` + ekstensi | `Dashboard::render()` | **Active (Stage 3)** |
| 15 | `NotificationAudienceExtensionContract.php` | `OrganizationUnitAudienceExtension` (`app/Extensions/OrganizationScope/Audience/OrganizationUnitAudienceExtension.php`) | `CampaignService::registerAudienceExtension()` | **Active (Stage 3)** |
| 16 | `LookupReconciliationContract.php` | `RoleLookupReconciler` (`app/Extensions/ImportExport/Reconcilers/RoleLookupReconciler.php`, mencakup `lookupOptions()`) | `UniversalImportWizard`, `ValidationAndDeduplicationEngine` | **Active (Stage 3)** |
| 17 | `GlobalSearchProviderContract.php` | `MenuSearchProvider`, `UserSearchProvider`, `AuditCorrelationSearchProvider`, `FormSearchProvider` | `GlobalSearchRegistry`, `GlobalCommandPalette` (`Ctrl+K`) | **Active (Stage 3)** |
| 18 | `ReportSourceContract.php` | `UsersReportSource`, `AuditSummaryReportSource`, `FormSubmissionsReportSource` | `ReportSourceRegistry`, `ReportBuilderService` | **Active (Stage 4)** |
| 19 | `ReportSourceRegistry.php` | Singleton di `ReportingExtension` | `ReportBuilderService`, `ReportBuilderIndex` | **Active (Stage 4)** |

---

## 5. Dokumen Terkait
- [System Architecture](system-architecture.md)
- [Dependency Map](dependency-map.md)
- [Module Catalog](../modules/module-catalog.md)
- [Module Development Guide](../development/module-development.md)
