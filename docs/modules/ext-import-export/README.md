# Extension Module — Universal Import & Export (`import_export`)

## 1. Tujuan Bisnis & Ruang Lingkup
Ekstensi **`import_export`** menyediakan mesin impor spreadsheet 5 langkah universal (`UniversalImportWizard`: Upload -> Sheet & Header -> Column Mapping & Profiles -> Staging Validation/Deduplication -> Async Execution) berbasis `ImportAdapterContract` dan ekspor XLSX streaming hemat memori `O(1)` (`StreamingXlsxWriter`) dengan proteksi anti-formula injection (`FormulaInjectionSanitizer`).

- **Tier 1 Gate:** `EXT_IMPORT_EXPORT_ENABLED` (`config/platform.php:68-71`, default `true`)
- **Tier 2 Gate:** `module.import_export` (`routes/web.php:94`, `GenericImportDownloadController`)
- **Extension Class:** `App\Extensions\ImportExport\ImportExportExtension`
- **Status Implementasi:** **Implemented (1 Adapter Terdaftar; 1 Bug Inline Edit)**

---

## 2. Komponen & Traceability Kode

| Lapisan | File Implementasi Aktual |
| :--- | :--- |
| **Contracts & Adapters** | `ImportAdapterContract`, `LookupReconciliationContract` (unused); `app/Extensions/ImportExport/Adapters/{AbstractImportAdapter,UserImportAdapter}.php` (saat ini baru 1 adapter konkret!) |
| **12 Engine Services & Export** | `app/Extensions/ImportExport/Services/{ImportAdapterRegistry,ImportFileService,StreamingSpreadsheetReader,HeaderDetectionEngine,DataProfilingService,IntelligentMappingEngine,MappingProfileService,NormalizationAndTransformPipeline,ValidationAndDeduplicationEngine,ImportExecutionService,ImportReportExportService,ImportCleanupService}.php`; `Export/{StreamingXlsxWriter,FormulaInjectionSanitizer}.php` |
| **UI, Download & Jobs** | `app/Livewire/Extensions/Import/{UniversalImportWizard,ImportHistoryModal}.php` (dibuka via modal event, tanpa item sidebar), `app/Http/Controllers/Internal/GenericImportDownloadController.php` (`GET /internal/imports/{jobUuid}/{type}`), `app/Jobs/Tracked/{PrepareImportStagingJob,ExecuteGenericImportJob}.php` |
| **Models & 6 Tables** | `ImportMappingProfile`, `ImportMappingProfileVersion`, `ImportJob`, `ImportFile`, `ImportMapping`, `ImportStagingRow` (`database/migrations/extensions/import_export/0001_01_13_000000_create_import_export_tables.php`) |
| **Policy & Manifests** | `ImportJobPolicy` (`imports.view`, `imports.execute`, `imports.profiles.manage`); manifests `extension.import_export.uploads` (`imports/`) & `extension.import_export.reports` (`imports/reports/`) |

---

## 3. Temuan Bug, Kualitas Skema & Keamanan Terverifikasi
1. **[HIGH BUG] Broken Inline Row Editing (`app/Livewire/Extensions/Import/UniversalImportWizard.php:723`):** Mengecek `$field->isEditableInPreview`, sedangkan `FieldSchema` (`DTO/FieldSchema.php:138`) mendefinisikan properti `$editableInPreview` — selalu bernilai falsy sehingga edit inline baris staging gagal!
2. **[MEDIUM DRIFT] Interface Mismatch (`UniversalImportWizard.php:1014`):** Memanggil `->lookupOptions()` pada `LookupReconciliationContract`, padahal method tersebut tidak dideklarasikan di interface (saat ini belum memicu crash karena 0 implementasi terdaftar).
3. **[MEDIUM SCHEMA]:** 3 kolom JSON di-overload menyimpan `_meta` (`import_jobs.lookup_overrides`, `import_files.detected_headers`, `import_staging_rows.normalized_data`); `import_staging_rows` tidak memiliki `MassPrunable` (tumbuh tak terbatas) dan kekurangan indeks `(import_job_id, has_lookup_issue)` & `(import_job_id, row_number)`.
4. **[LOW DEFENSE-IN-DEPTH]:** `ValidationAndDeduplicationEngine::applyMetaFilter()` (`:521-538`) menginterpolasi `$metaKey` ke ekspresi JSON SQL tanpa validasi regex allowlist; `UniversalImportWizard.php` (1.355L) adalah God component #3 terbesar di aplikasi.

---

## 4. Dokumen Terkait
- [Core Task Queue](../core-task-queue/README.md)
- [Data Integrity Audit](../../database/data-integrity.md)
- [Code Quality Audit](../../quality/code-quality.md)
