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
| **Livewire UI** | `app/Livewire/System/DinamisForm/Service/{ServiceIndex,ServiceForm,ServiceSchemaBuilder,ServiceStatusManager}.php`, `app/Livewire/Modals/ServiceFormPreviewModal.php` |
| **Services, Jobs & Model** | `app/Services/StatusRegistry.php`, `app/Helpers/StatusHelper.php`, `app/Jobs/Tracked/BulkDeleteServiceCatalogJob.php`, `app/Models/ServiceCatalog.php` |
| **Table & Migration** | `service_catalogs` (`database/migrations/extensions/service_catalog/0001_01_12_000000_create_service_catalogs_table.php`), seeder `ServiceCatalogSeeder.php` |

---

## 3. Temuan Teknis & Dependensi Kritis
1. **Hard Dependency ke `dynamic_forms`:** Tabel `service_catalogs` memiliki FK `form_id -> forms(id) [nullOnDelete]`, serta `ServiceSchemaBuilder` & `ServiceStatusManager` mengedit langsung `FormSection`/`FormField`/`FormStatus`. Jika `EXT_DYNAMIC_FORMS_ENABLED=false` sementara `EXT_SERVICE_CATALOG_ENABLED=true`, **`php artisan migrate` gagal**.
2. **Tier-1 Gate Omission di Policy (`ServiceCatalogPolicy.php:57-60`):** `isModuleEnabled()` hanya mengecek Tier 2 (`FeatureFlagService`), tidak mengecek Tier 1 `config('platform.extensions.service_catalog.enabled')`.
3. **Database & Performa:** `service_catalogs` memiliki **0 indeks sekunder** (tidak ada indeks pada `parent_id`, `form_id`, `is_active`, `deleted_at`), `parent_id` memakai `cascadeOnDelete()` (menghapus kategori memusnahkan seluruh sub-tree!), dan accessor `getEffectiveFormAttribute()` (`ServiceCatalog.php:71-141`) rentan N+1 saat traversal `$this->parent`.
4. **Livewire Security Hygiene:** Properti ID pada `ServiceForm`, `ServiceStatusManager`, dan `ServiceSchemaBuilder` belum diberi atribut `#[Locked]`.

---

## 4. Dokumen Terkait
- [Dynamic Forms Extension](../ext-dynamic-forms/README.md)
- [Dependency Map](../../architecture/dependency-map.md)
- [Data Integrity Audit](../../database/data-integrity.md)
