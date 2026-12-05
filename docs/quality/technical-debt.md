# Technical Debt Register — xProject

> [!NOTE]
> **Status Penyelesaian Pasca Stage 1–5 & Campaign M0–M11 (5 Desember 2026):** Seluruh item utang teknis `TD-01` s.d. `TD-09` telah **SELESAI** atau direduksi ke kondisi terkendali:
> - `TD-01` (**Workflow Engine & SOP**): Dibangun penuh di Stage 4 (`WorkflowExtension`, 5 tabel, SLA, audit `STREAM_WORKFLOW`) dan dikonsolidasikan langsung ke `ServiceStatusManager` + `FormSubmissions` (standalone `WorkflowStudio` dihapus).
> - `TD-02` (**Dual-Stack**): 5 dual-stack dikonsolidasi; `WithCustomTraits` didepresiasi & 4 pemakainya dimigrasikan ke `WithSweetAlert` (M1); proxy `app/Models/*` dipertahankan terkendali untuk integritas morph.
> - `TD-03` (**Orphan Models & Legacy**): 14 model orphan dihapus (Stage 2); `IamAccessRequest*`/`MyAccessRequests` dihapus (retired).
> - `TD-04` (**Frontend Bloat & 7-Gate UI/UX**): Trezo + 24 CSS mati + 48 JS mati + 808 aset statis mati dibersihkan (`public/build/assets` turun `8.06 MB -> 3.64 MB`, `vendor.css` `1,246.44 kB`, `0` warning); seluruh `wire:confirm`/dead `sweet-alert`/native `<select>` dimigrasikan (M7).
> - `TD-05` (**God Classes**): Builder diekstrak ke `FormBuilderEditor` reusable, dan duplikasi/silent catch pada `DashboardService`, `StorageService`, `UniversalImportWizard`, `StorageCenter`, `PageDinamisForm`, & `ServiceSchemaBuilder` dirapikan (M1).
> - `TD-06` (**Packages**): 14 paket unused dicabut + `laravel/framework 13.45.0` & `vite 8.4.1` -> `0` Composer/NPM CVE.
> - `TD-07` (**DB & Seeders**): `39` indeks baru (`2026_12_05_000003` + `000022`), `mbtiles` dihapus, `SystemBootstrapSeeder` vs `DemoSeeder` dipisah aman, `FormSeeder` dibersihkan, `16` factories valid (M2/M3).
> - `TD-08` (**DevOps & CLI**): CI/Docker/`pint.json`, `0` `env()` luar-config, `platform:doctor`, sinkronisasi `16` ekstensi di `scripts/` & `.env.example`, guard `--dry-run`/`--force` pada command destruktif (M4/M5).
> - `TD-09` (**IoC Contracts & Traits**): `19/19` kontrak IoC aktif; `HasDataScope` aktif di `OrganizationUnit`; `DashboardWidgetRegistry` aktif; `MediaObserver` terdaftar; `WithProgressiveDeferredLoad` diadopsi luas.

Dokumen ini mengkonsolidasikan seluruh utang teknis struktural, residu domain warisan, duplikasi arsitektur, dan ketidaksinkronan tooling yang ditemukan selama audit menyeluruh repositori **xProject**.

---

## 1. Kategori Utang Teknis & Prioritas Refactoring

| ID | Kategori | Deskripsi Utang Teknis (Bukti Spesifik) | Dampak Jangka Panjang | Prioritas |
| :--- | :--- | :--- | :--- | :---: |
| **`TD-01`** | **Phantom Extension (`workflow`)** | `README.md`, `scripts/*`, `.env.example`, `PlatformInitCommand`, seeder, & `FormSubmissions` merujuk `workflow`, tetapi tidak ada di `config/platform.php` & 0 kode PHP/UI (`database/migrations/extensions/workflow/` tak pernah dimuat). | Membingungkan developer baru, menulis config mati ke `.env`, dan berisiko crash di `FormSubmissions`. | **P1** |
| **`TD-02`** | **Dual-Stack & 50 Compatibility Shims** | 50 file shim tipis + 4 duplikat asli (`GoogleDriveProvider`, `CloudStorageManager`, `UploadBackupToCloudJob`, `IamSimulatorService`) + `SessionInventoryService` (282L unused) + dual engine `DinamisForm` vs `DynamicForms` + dual WA service + siklus namespace `Platform\Iam` <-> `Models\Iam`. | Bug fix atau patch keamanan di satu stack sering terlewat pada stack lainnya. | **P1** |
| **`TD-03`** | **14 Orphan Models & 8 Broken Legacy Controllers/Modals/Traits** | 8 model menarget tabel yang sudah dihapus `2026_12_04_000001` (`BackupLog`, `StorageOrphanedFile`, `WaNotificationTemplate`, dll.) + 6 model tabel tak pernah dibuat (`IamRoleMetadata`, `IamPermissionGroupItem`, `IamRoutePermission`) + dead AMANBG/SIDAK files (`Api\DashboardController`, `ModalFilePreview`, `ModalSendMessageWA`, `WithFPDF`, `WithDataStatistic`, `SurveyDetail`, `ImageEditorController`, `TableNotifications`, `PageUserList`, `MapLayout`). | Risiko fatal error SQL/ClassNotFound dan kebingungan saat mencari kode aktif. | **P1** |
| **`TD-04`** | **Frontend Dual-Theme Bloat & 11.710 Baris Inline Blade** | `vendor.css` (1,7 MB) menggabungkan **DashLite + Trezo**; `partials/scripts.blade.php` memuat 30 script (5,3 MB) incl. TinyMCE/FullCalendar/Quill 3×; 62 Blade file berisi 11.710L inline CSS/JS; `public/` = 121 MB (aset template & foto survey lama); 161 residu nama `armada`/`warga`/`trezo_theme`. | Payload awal 7,5 MB, konflik cascade CSS, dan melanggar aturan pemisahan frontend + CSP. | **P1** |
| **`TD-05`** | **7 God Classes (>1.000 Baris)** | `StorageService` (1.811L), `DashboardService` (1.666L), `UniversalImportWizard` (1.355L), `StorageCenter` (1.315L), `JobProgress` (1.201L), `FormBuilder` (1.193L), `PageDinamisForm` (1.035L), plus `User` (609L). | Sulit diuji secara unit, rawan regresi saat fitur ditambah. | **P2** |
| **`TD-06`** | **Unused & Legacy Packages (Composer + NPM)** | Composer unused/legacy: `xdiego1st/laravel-mapku` (membuka route publik!), `codedge/laravel-fpdf`, `milon/barcode`, `anhskohbo/no-captcha`, `barryvdh/laravel-dompdf`, `laravolt/avatar`, `phpoffice/phpword`, `riskihajar/terbilang`, `shetabit/visitor`, `deployer/deployer`, `laravel/sail`, `spatie/laravel-ignition`. NPM unused/EOL: `axios` (0 pakai), `@tailwindcss/forms` (0 pakai), `vite 4.4.11` (EOL). | Memperluas attack surface CVE & memperlambat build/install. | **P1** |
| **`TD-07`** | **Database Schema & Seeder Hygiene** | 7 benturan `SoftDeletes` + `UNIQUE`; 15+ indeks FK hilang; 3 kolom JSON `import_*` overloaded `_meta`; koneksi legacy `mbtiles` di `config/database.php`; `FormSeeder` masih `data-warga-pku` + 8 duplikat kunci `'input_desc'`; `WebSettingsSeeder` typo `'Linkedln'` & no HP riil; `LetterFormatSeeder` reset counter ke 0; 247 silent `catch`. | Risiko integritas data, degradasi query PostgreSQL, & kontaminasi domain pada proyek baru. | **P1** |
| **`TD-08`** | **DevOps, VCS & Environment Drift** | Tanpa `.git`/`.gitignore`/CI pipeline/`pint.json`/Docker; `.env.example` kehilangan 187 kunci `env()` & menyertakan kunci mati `LIVEWIRE_CSP_SAFE`/`EXT_WORKFLOW_ENABLED`; `composer.json` pin `platform.php: 8.4.999` pada PHP 8.5; `_ide_helper.php` usang (Laravel 12.42); `fix-perms-laravel.sh` berisi `*.pekanbaru.go.id` & `npx rimraf node_modules`; `AGENTS.md` masih merujuk rule SIDAK `regional-tagging-target`. | Menghambat reproducibility CI/CD dan memicu kesalahan konfigurasi deployment. | **P1** |
| **`TD-09`** | **4 Unused Platform IoC Contracts & Incomplete Trait Adoption** | `DashboardWidgetRegistry`, `FileScannerContract`, `NotificationAudienceExtensionContract`, `LookupReconciliationContract` (drift `lookupOptions()`) belum dipakai; `HasDataScope` (0 model); `HasShimmerPlaceholder` (0/90); `WithProgressiveDeferredLoad` (25/58 = 43,1%); `MediaObserver` tidak terdaftar; `FormAnswerObserver` kosong; 11 screenshot `docs/assets/screenshots/` masih UI lama SELARAS. | Abstraksi yang sudah dibangun tidak memberikan manfaat penuh. | **P2** |

---

## 2. Dokumen Terkait
- [Code Quality Audit](code-quality.md)
- [Modular Monolith Assessment](../architecture/modular-monolith.md)
- [Product Evolution Roadmap](../roadmap/product-roadmap.md)
