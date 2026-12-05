# Extension Module — Declarative Report Builder (`reporting`)

> **Status Implementasi Terverifikasi: `Implemented` (Stage 4 — `EXT_REPORTING_ENABLED=true` default, `PROP-BIZ-03`)**

---

## 1. Gambaran Umum & Kontrol 2-Lapis
- **Extension Class:** `app/Extensions/Reporting/ReportingExtension.php` (`key = 'reporting'`, `featureFlagKey = 'module.reporting'`).
- **Tier 1 Toggle:** `EXT_REPORTING_ENABLED=true` di `config/platform.php`.
- **Migrasi:** `database/migrations/extensions/reporting/2026_12_05_000014_create_saved_reports_table.php` (**1 tabel:** `saved_reports`).

---

## 2. Arsitektur Kontrak & Sumber Data Terotorisasi
- **Platform Contracts:**
  - `app/Platform/Contracts/ReportSourceContract.php`
  - `app/Platform/Contracts/ReportSourceRegistry.php`
- **Built-In Authorized Sources:**
  - `app/Extensions/Reporting/Sources/UsersReportSource.php`
  - `app/Extensions/Reporting/Sources/AuditSummaryReportSource.php`
  - `app/Extensions/Reporting/Sources/FormSubmissionsReportSource.php`
- **Engine & Keamanan Ekspor:**
  - `app/Extensions/Reporting/Services/ReportBuilderService.php` — mengekspor laporan tersimpan ke format **XLSX** (`StreamingXlsxWriter` hemat RAM `O(1)`) dan **CSV** (kompatibel penuh PHP 8.5) dengan sanitasi `FormulaInjectionSanitizer` serta penyimpanan berkas di Private Media Vault + `RegisteredFileManifestRegistry`.
  - `app/Extensions/Reporting/Models/SavedReport.php`
  - `app/Http/Controllers/Extensions/SavedReportDownloadController.php` (`GET /internal/reports/{savedReport}/download`).
- **Policy & UI:** `app/Policies/ReportPolicy.php` (`reports.view`, `reports.manage`, `reports.export`), `app/Livewire/Extensions/Reporting/ReportBuilderIndex.php` (`GET /system/reports`).

---

## 3. Pengujian
- `tests/Feature/Stage4/Step7DocumentGenerationAndReportingTest.php`.

---

## 4. Dokumen Terkait
- [Modules Index](../README.md)
- [Import / Export Extension](../ext-import-export/README.md)
- [Module Architecture](../../architecture/module-architecture.md)
