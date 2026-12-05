# Extension Module — Dynamic Forms Studio (`dynamic_forms`)

## 1. Tujuan Bisnis & Ruang Lingkup
Ekstensi **`dynamic_forms`** menyediakan platform pembangun dan pengumpul formulir dinamis mandiri (`/system/forms`, `DEC-06`) dengan snapshot versi skema tak dapat diubah (`form_versions`), penyimpanan hibrida (`DEC-07`: JSON bersarang di `form_submissions.answers` + proyeksi terindeks di `form_submission_values`), katalog 21 tipe field, evaluasi logika kondisional, pelaporan, ekspor latar belakang, serta auto-fill berbasis skema untuk pengembangan lokal.

- **Tier 1 Gate:** `EXT_DYNAMIC_FORMS_ENABLED` (`config/platform.php:60-63`, default `true`)
- **Tier 2 Gate:** `module.dynamic_forms` (`routes/web.php:127,208,219`, `routes/api.php:18,23,40`)
- **Extension Class:** `App\Extensions\DynamicForms\DynamicFormsExtension`
- **Status Implementasi:** **Implemented (Stage 1–5 + Campaign M0–M11 — `FormBuilderEditor` & SOP Consolidated)**

---

## 2. Inventaris Komponen & Traceability Kode

| Lapisan | File Implementasi Aktual |
| :--- | :--- |
| **Extension Engine (v2)** | `app/Extensions/DynamicForms/{DynamicFormsExtension,FieldTypes/CoreFieldCatalog,FieldTypes/AbstractCoreFieldType,Services/FormSchemaService,Services/FormValidationCompiler,Services/FormSubmissionService,Services/ConditionalLogicEvaluator,Services/FormReportingService}.php` |
| **21 Core Field Types** | `Text`, `Textarea`, `Number`, `Email`, `Phone`, `Date`, `Time`, `DateTime`, `Select`, `MultiSelect`, `Radio`, `Checkbox`, `Toggle`, `File`, `Image`, `Camera`, `Signature`, `Location`, `Repeater`, `SectionHeading`, `Divider` (didaftarkan ke `CustomFieldTypeRegistry`) |
| **Livewire Studio & Renderer** | `app/Livewire/Components/FormBuilderEditor.php` (shared reusable builder), `app/Livewire/Extensions/DynamicForms/{FormIndex,FormBuilder,FormSubmissions,FormReport,Jobs/ExportFormSubmissionsJob}.php`, `app/Livewire/Form/PageDinamisForm.php` |
| **REST API** | `app/Http/Controllers/Api/FormController.php`, `app/Http/Resources/DinamisForm/*` |
| **Helper & Auto-Fill Services** | `app/Services/DinamisForm/{DynamicFormAutoFillService,DynamicFormDummyMediaService,DynamicFormRuleParser,DynamicFormSyncTracker}.php`, `app/Traits/DinamisForm/{FormHelper,HasFormSummary,WithDraftFormData,WithDynamicConfiguration,WithFormDinamis,WithFormDinamisAutoFill}.php` |
| **Models & 8 Tables** | `App\Models\DinamisForm\{Form,FormSection,FormField,FormStatus,FormAnswer}` + `App\Extensions\DynamicForms\Models\{FormVersion,FormSubmission,FormSubmissionValue}` (migrasi `0001_01_10`, SOP `2026_12_05_000020`/`000021`, & indeks `2026_12_05_000022`) |
| **Policies, Manifest & CLI** | `FormSubmissionPolicy`, `FormAnswerPolicy`; manifest `extension.dynamic_forms.uploads` (`private` disk); commands `forms:update` & `dinamis-form:generate-dummy-media`; `config/dinamis-form.php` |

---

## 3. Pengetahuan Desain Unik (Livewire Best Practices & Auto-Fill)
- **Livewire Nested Array & Morphdom:** Mutasi nested array repeater wajib dilakukan lewat re-assignment array terstruktur (bukan `Arr::forget` parsial tanpa re-index), setiap node dinamis wajib memiliki `wire:key` stabil berbasis `field_uuid`, dan komponen Blade meneruskan `$attributes` agar reaktivitas `is_reactive` tetap sinkron.
- **Schema-Driven Auto-Fill (Local Only):** `DynamicFormAutoFillService` dan `config/dinamis-form.php` menghasilkan data dummy generik berbasis tipe & aturan field (terkunci untuk lingkungan `local` saja).

---

## 4. Pembaruan Konsolidasi & Perbaikan Terverifikasi (Stage 1–5 & M1–M11)

1. **SSRF, Upload & Bypass `#[Locked]` (Stage 1 — Closed):** `PageDinamisForm::executeFieldAction()` kini divalidasi `UrlSafetyValidator` tanpa meneruskan cookie sesi; `FormHelper::processUpload()` memakai MIME `finfo` + `FileScannerContract`; `WithCustomTraits::setProperty()` & `WithSweetAlert::verifyPasswordAndCall()` menerapkan allowlist ketat dan dipindahkan ke `WithSweetAlert`.
2. **REST API Security & Encryption (Stage 1–2 — Closed):** `Api\FormController` mengaktifkan `encryptSensitive: true` pada `submit()`/`resubmit()`, `throttle:api` aktif, dan `FormFieldResource` array-safe.
3. **Konsolidasi `FormBuilderEditor` & Keamanan PCRE/ReDoS (M1 & M5 — Closed):** Builder studio diekstrak ke `app/Livewire/Components/FormBuilderEditor.php` (dipakai bersama oleh `FormBuilder` dan `ServiceSchemaBuilder`), lengkap dengan `#[Locked]` pada `$formId`/`$context`/`$inspectingVersionNumber`, guard otorisasi pada `updated()`, dan proteksi regex catastrophic backtracking (ReDoS) di `validateSafeRegexPattern()`.
4. **Performa & Bulk Authorization `FormSubmissions` (M6 & M7 — Closed):** `FormSubmissionService::ensureSyncedSopDefinition()` menyingkronkan definisi SOP hanya saat versi `StatusRegistry` berubah (`-69.6%` query); `FormSubmissions` mengimplementasikan `WithProgressiveDeferredLoad`, `authorizeBulkAction()` fail-closed (`FormSubmissionPolicy::delete`), dan konfirmasi SweetAlert2 `$confirmBulkAction`.
5. **SOP Columns & Composite Indexes (M2 — Closed):** Kolom SOP pada `form_statuses` (`sla_hours`, `allowed_roles`, `allowed_from_keys`, `requires_note`, `allow_requester`, `allow_revision`, `notify_applicant`) serta indeks `idx_form_statuses_form_order` & `idx_form_submissions_form_del_created` aktif lintas SQLite/PostgreSQL.

---

## 5. Dokumen Terkait
- [Workflow Extension (SOP Engine)](../ext-workflow/README.md)
- [Service Catalog Extension](../ext-service-catalog/README.md)
- [API Endpoints Catalog](../../api/endpoints.md)
- [Security Audit Findings](../../security/audit-findings.md)
