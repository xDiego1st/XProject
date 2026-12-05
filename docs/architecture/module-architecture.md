# Module Architecture — Ekstensi 2-Lapis & Kontrak IoC

## 1. Tujuan & Ruang Lingkup
Dokumen ini membedah mekanisme modularitas **xProject**: bagaimana ekstensi didaftarkan dan dikendalikan melalui **Kontrol Ekstensi 2-Lapis (`DEC-05`)**, bagaimana `PlatformExtensionsServiceProvider` mem-boot setiap ekstensi, serta katalog lengkap seluruh **16 Kontrak & Registri IoC** di `app/Platform/Contracts/`.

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

### Detail Implementasi & Bug Arsitektur Terverifikasi
1. **Tier 1 (Deploy-Time — `config/platform.php:59-100`)**:
   - Mendaftarkan **10 ekstensi** (`dynamic_forms`, `service_catalog`, `import_export`, `campaigns`, `organization_scope`, `document_numbering`, `digital_signature`, `api_access_keys`, `visitor_analytics`, `short_urls`), seluruhnya `enabled => true` secara default.
   - `PlatformExtensionsServiceProvider::loadExtensionMigrations()` (`app/Providers/PlatformExtensionsServiceProvider.php:67-81`) hanya memuat migrasi untuk kunci yang hadir dan bernilai `true` di `config/platform.php`.
   - **Anomali `workflow`**: karena `workflow` tidak terdaftar di `config/platform.php`, folder migrasi `database/migrations/extensions/workflow/` tidak pernah dimuat oleh Artisan.
2. **Tier 2 (Runtime — `App\Platform\Iam\FeatureFlagService`)**:
   - Menyediakan kontrol dinamis via tabel `iam_feature_flags` & `iam_feature_flag_targets` (jadwal `starts_at`/`ends_at`, override per user, override per role, `conditions`, dan persentase rollout deterministik berbasis `crc32`).
   - Ditegakkan pada rute lewat middleware `feature:module.<key>` (`FeatureFlagMiddleware`) dan pada sidebar lewat `SidebarService::canShow()`.
3. **Bug Boot pada Targeted Rollout (`app/Providers/PlatformExtensionsServiceProvider.php:109-112`)**:
   - Di dalam `bootRegisteredExtensions()`, provider memanggil `if (! $configEnabled || ! $extension->isEnabled()) { continue; }`.
   - Karena `boot()` berjalan sebelum autentikasi request (`auth()->user()` bernilai `null`), jika seorang admin mematikan flag `module.<key>` secara global (`is_enabled = false`) lalu mengaktifkannya khusus untuk role `ADMIN` atau user uji tertentu via `iam_feature_flag_targets`, maka `$extension->isEnabled()` mengembalikan `false` saat boot. Akibatnya **Policy, file manifest, dan layanan ekstensi tidak pernah diregistrasi**, sehingga fitur *targeted rollout* gagal untuk ekstensi tersebut.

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

## 4. Katalog Lengkap 16 Kontrak & Registri IoC (`app/Platform/Contracts/`)

| # | File Kontrak / Registri | Implementasi / Pendaftar | Konsumen Aktual | Status |
| :---: | :--- | :--- | :--- | :--- |
| 1 | `PlatformExtensionContract.php` | 10 kelas `*Extension` di `app/Extensions/*` | `PlatformExtensionsServiceProvider` | **Active** |
| 2 | `RegisteredFileManifestRegistry.php` | 3 core manifests (`PlatformCoreServiceProvider:159-198`) + 10 ekstensi | `StorageService::getRegisteredDatabaseFiles()` (`:340-355`), `scanUnusedTemplateAssets()` (`:1227`) | **Active** |
| 3 | `SidebarCounterRegistry.php` | Diisi secara lazy oleh `SidebarCounterBootstrap::ensureRegistered()` | `SidebarCounterBadge::computeCount()` | **Active** |
| 4 | `SidebarCounterResolverContract.php` | `UserCounterResolver`, `GenericModelCounterResolver` | `SidebarCounterRegistry` | **Active** |
| 5 | `StorageProviderContract.php` | `LocalStorageProvider`, `S3CompatibleProvider`, `GoogleDriveProvider` | `CloudStorageManager`, `StorageFilesystemBridge` | **Active** |
| 6 | `NotificationChannelContract.php` | `InAppChannel`, `MailChannel`, `WhatsAppChannel`, `BroadcastChannel` | `NotificationOrchestrator` (`:35-49`) | **Active** |
| 7 | `DatabaseInspectorDriverContract.php` | `PostgresInspectorDriver`, `MySqlInspectorDriver`, `SqliteInspectorDriver` | `DatabaseMonitorService::resolveDriver()` | **Active** |
| 8 | `CustomFieldTypeContract.php` | `AbstractCoreFieldType` (21 field types di `DynamicForms`) | `CoreFieldCatalog`, `FormValidationCompiler`, `FormBuilder` | **Active** |
| 9 | `CustomFieldTypeRegistry.php` | `CoreFieldCatalog::registerAll()` (`DynamicFormsExtension:143`) | `FormValidationCompiler`, `FormBuilder` | **Active** |
| 10 | `ImportAdapterContract.php` | `AbstractImportAdapter`, `UserImportAdapter` | `ImportAdapterRegistry`, `PrepareImportStagingJob`, `ExecuteGenericImportJob` | **Active** (baru 1 adapter konkret) |
| 11 | `WorkflowSubjectContract.php` | `FormSubmission` (`app/Extensions/DynamicForms/Models/FormSubmission.php:22`) | **0 mesin workflow konsumen** (ekstensi `workflow` tidak ada) | **Partially Used** |
| 12 | `FileScannerContract.php` | `DefaultFileScanner` (diikat di `PlatformCoreServiceProvider:92`) | **0 pemanggil** di seluruh alur upload! | **Unused (Security Gap)** |
| 13 | `DashboardWidgetContract.php` | **0 implementasi** | **0 konsumen** | **Unused** |
| 14 | `DashboardWidgetRegistry.php` | Singleton di `PlatformCoreServiceProvider:84`, **0 widget terdaftar** | **0 konsumen** | **Unused** |
| 15 | `NotificationAudienceExtensionContract.php` | **0 implementasi** | Diterima oleh `CampaignService::registerAudienceExtension()` (`:51`), tidak pernah diisi | **Unused** |
| 16 | `LookupReconciliationContract.php` | **0 implementasi** | Referensi opsional di `AbstractImportAdapter`, `ValidationAndDeduplicationEngine`, dan **`UniversalImportWizard:1014` memanggil `->lookupOptions()` yang tidak ada di interface!** | **Unused + Interface Drift** |

---

## 5. Dokumen Terkait
- [System Architecture](system-architecture.md)
- [Dependency Map](dependency-map.md)
- [Module Catalog](../modules/module-catalog.md)
- [Module Development Guide](../development/module-development.md)
