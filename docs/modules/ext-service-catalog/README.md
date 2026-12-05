# Extension Module — Service Catalog (`service_catalog`)

## 1. Tujuan Bisnis & Ruang Lingkup
Ekstensi **`service_catalog`** mengelola struktur hierarkis katalog layanan (kategori -> sub-layanan -> varian) serta pemetaannya ke skema formulir dinamis dan status tahapan SOP (dipisahkan dari `dynamic_forms` dan dibersihkan dari kolom tarif legacy `price_umum`/`price_komersil` sesuai `DEC-06`).

- **Tier 1 Gate:** `EXT_SERVICE_CATALOG_ENABLED` (`config/platform.php:64-67`, default `true`)
- **Tier 2 Gate:** `module.service_catalog` (`routes/web.php:223`, `config/sidebar.php:39-41`)
- **Extension Class:** `App\Extensions\ServiceCatalog\ServiceCatalogExtension`
- **Status Implementasi:** **Implemented**

---

## 2. Komponen & Traceability Kode

| Lapisan | File Implementasi Aktual |
| :--- | :--- |
| **Extension & Policy** | `app/Extensions/ServiceCatalog/ServiceCatalogExtension.php`, `app/Policies/ServiceCatalogPolicy.php` (`services.view`, `services.manage`) |
| **Routes** | `/system/dinamis-form/layanan`, `/system/dinamis-form/layanan/status-sop`, `/system/dinamis-form/layanan/{id}/form`, `/system/dinamis-form/layanan/{id}/status-sop` |
| **Livewire UI** | `app/Livewire/System/DinamisForm/Service/{ServiceIndex,ServiceForm,ServiceSchemaBuilder,ServiceStatusManager}.php`, `app/Livewire/Components/FormBuilderEditor.php` (embedded builder), `app/Livewire/Modals/ServiceFormPreviewModal.php` |
| **Services, Jobs & Model** | `app/Services/StatusRegistry.php` (versioned memoization & cache), `app/Helpers/StatusHelper.php`, `app/Extensions/Workflow/Services/WorkflowEngineService.php`, `app/Jobs/Tracked/BulkDeleteServiceCatalogJob.php`, `app/Models/ServiceCatalog.php` |
| **Table & Migration** | `service_catalogs` (`0001_01_12`), `form_statuses` (SOP `2026_12_05_000020`/`000021`), + indeks `2026_12_05_000003` & `2026_12_05_000022`; seeder `ServiceCatalogSeeder.php` |

---

## 3. Konsolidasi & Hardening Terverifikasi (Stage 2 & M1–M10)
1. **Dependensi ke `dynamic_forms` & `workflow`:** `service_catalogs` memiliki FK `form_id -> forms(id) [nullOnDelete]`, `ServiceSchemaBuilder` mendelegasikan editor skema ke reusable `FormBuilderEditor`, dan `ServiceStatusManager` mengintegrasikan tata kelola SOP approval langsung bersama `WorkflowEngineService` (menggantikan standalone `WorkflowStudio`).
2. **Tier-1 + Tier-2 Gate & Indeks (Stage 2 & M2):** `ServiceCatalogPolicy` mengecek Tier 1 + Tier 2; `service_catalogs` telah dilengkapi indeks sekunder (`2026_12_05_000003`), dan `form_statuses` memiliki indeks komposit `idx_form_statuses_form_order` (`2026_12_05_000022`).
3. **Cross-Form IDOR & `#[Locked]` (M5):** `ServiceStatusManager` mengunci `$formId`, `$isEdit`, `$statusIndex`, `$editingStatusId` dengan `#[Locked]`, mengeksekusi `Gate::authorize(...)` melalui `ServiceCatalogPolicy`, dan membatasi seluruh query `editStatus()`, `saveStatus()`, `deleteStatus()`, `moveUp()`, `moveDown()` dengan `->where('form_id', $this->formId)`.
4. **Performa `StatusRegistry` & UI Modal (M6 & M7):** `StatusRegistry::getConfig()` & `all()` memakai request-aware versioned memoization (`-99.5%` SQL query); modal `ServiceStatusManager` dilengkapi `<x-custom.forms.select2>` + `dropdownParent`, `@keydown.escape.window`, `select2:sync-values`, SweetAlert2 `$confirmAction`, dan ToastMagic.

---

## 4. Dokumen Terkait
- [Dynamic Forms Extension](../ext-dynamic-forms/README.md)
- [Dependency Map](../../architecture/dependency-map.md)
- [Data Integrity Audit](../../database/data-integrity.md)
