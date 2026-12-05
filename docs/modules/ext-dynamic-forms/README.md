# Extension Module — Dynamic Forms Studio (`dynamic_forms`)

## 1. Tujuan Bisnis & Ruang Lingkup
Ekstensi **`dynamic_forms`** menyediakan platform pembangun dan pengumpul formulir dinamis mandiri (`/system/forms`, `DEC-06`) dengan snapshot versi skema tak dapat diubah (`form_versions`), penyimpanan hibrida (`DEC-07`: JSON bersarang di `form_submissions.answers` + proyeksi terindeks di `form_submission_values`), katalog 21 tipe field, evaluasi logika kondisional, pelaporan, ekspor latar belakang, serta auto-fill berbasis skema untuk pengembangan lokal.

- **Tier 1 Gate:** `EXT_DYNAMIC_FORMS_ENABLED` (`config/platform.php:60-63`, default `true`)
- **Tier 2 Gate:** `module.dynamic_forms` (`routes/web.php:127,208,219`, `routes/api.php:18,23,40`)
- **Extension Class:** `App\Extensions\DynamicForms\DynamicFormsExtension`
- **Status Implementasi:** **Implemented (dengan Bug Kritis & Dual-Engine Legacy)**

---

## 2. Inventaris Komponen & Traceability Kode

| Lapisan | File Implementasi Aktual |
| :--- | :--- |
| **Extension Engine (v2)** | `app/Extensions/DynamicForms/{DynamicFormsExtension,FieldTypes/CoreFieldCatalog,FieldTypes/AbstractCoreFieldType,Services/FormSchemaService,Services/FormValidationCompiler,Services/FormSubmissionService,Services/ConditionalLogicEvaluator,Services/FormReportingService}.php` |
| **21 Core Field Types** | `Text`, `Textarea`, `Number`, `Email`, `Phone`, `Date`, `Time`, `DateTime`, `Select`, `MultiSelect`, `Radio`, `Checkbox`, `Toggle`, `File`, `Image`, `Camera`, `Signature`, `Location`, `Repeater`, `SectionHeading`, `Divider` (didaftarkan ke `CustomFieldTypeRegistry`) |
| **Livewire Studio & Renderer** | `app/Livewire/Extensions/DynamicForms/{FormIndex,FormBuilder,FormSubmissions,FormReport,Jobs/ExportFormSubmissionsJob}.php`, `app/Livewire/Form/PageDinamisForm.php` (1.035L) |
| **REST API** | `app/Http/Controllers/Api/FormController.php`, `app/Http/Resources/DinamisForm/*` |
| **Legacy Coexisting Engine** | `app/Services/DinamisForm/{DynamicFormAutoFillService,DynamicFormDummyMediaService,DynamicFormRuleParser,DynamicFormSyncTracker}.php`, `app/Traits/DinamisForm/{FormHelper,HasFormSummary,WithDraftFormData,WithDynamicConfiguration,WithFormDinamis,WithFormDinamisAutoFill}.php` |
| **Models & 8 Tables** | `App\Models\DinamisForm\{Form,FormSection,FormField,FormStatus,FormAnswer}` + `App\Extensions\DynamicForms\Models\{FormVersion,FormSubmission,FormSubmissionValue}` (`database/migrations/extensions/dynamic_forms/0001_01_10_000000_create_dynamic_forms_tables.php`) |
| **Policies, Manifest & CLI** | `FormSubmissionPolicy`, `FormAnswerPolicy`; manifest `extension.dynamic_forms.uploads` (`private` disk); commands `forms:update` & `dinamis-form:generate-dummy-media`; `config/dinamis-form.php` |

---

## 3. Pengetahuan Desain Unik (Livewire Best Practices & Auto-Fill)
- **Livewire Nested Array & Morphdom:** Mutasi nested array repeater wajib dilakukan lewat re-assignment array terstruktur (bukan `Arr::forget` parsial tanpa re-index), setiap node dinamis wajib memiliki `wire:key` stabil berbasis `field_uuid`, dan komponen Blade meneruskan `$attributes` agar reaktivitas `is_reactive` tetap sinkron.
- **Schema-Driven Auto-Fill (Local Only):** `DynamicFormAutoFillService` dan `config/dinamis-form.php` menghasilkan data dummy generik berbasis tipe & aturan field (terkunci untuk lingkungan `local` saja).

---

## 4. Temuan Kritis, Bug & Kesenjangan Terverifikasi

1. **[CRITICAL SECURITY] Authenticated SSRF & Cookie Relay (`app/Livewire/Form/PageDinamisForm.php:932-988`):** Method publik `executeFieldAction(string $url, ...)` mengirim `Http::withCookies(request()->cookies->all(), request()->getHost())->get/post($url, $payload)` ke `$url` dari client tanpa `UrlSafetyValidator` atau validasi terhadap skema form!
2. **[CRITICAL SECURITY] Bypass `#[Locked]` via `WithCustomTraits::setProperty()` (`:58-63`):** Diwarisi `PageDinamisForm` melalui `WithFormDinamis`.
3. **[HIGH BUG] Route Param Mismatch (`PageDinamisForm.php:63` vs `routes/web.php:126`):** Route memakai `{id?}`, sedangkan `mount($slug, $ids = null)` mengharapkan `$ids`.
4. **[HIGH BUG] Crash Risk Referensi `WorkflowState` (`FormSubmissions.php:10,396-404`):** Memanggil `App\Extensions\Workflow\Models\WorkflowState::query()` hanya dengan guard `Schema::hasTable('workflow_states')` tanpa `class_exists()`. `FormReportingService::aggregateWorkflowStatuses()` (`:127-130`) berupa stub `[]`.
5. **[HIGH SECURITY] Enkripsi Field Sensitif & Rate Limit di API (`Api/FormController.php`, `routes/api.php:23-28,41`):** `FormController` memanggil `submit()`/`resubmit()` tanpa `encryptSensitive: true` (default `false` sehingga field `is_sensitive` disimpan plaintext!); rute form API melepas `throttle:api`; `FormHelper::processUpload()` (`:745`) memakai `$file->getClientOriginalExtension()`.
6. **[MEDIUM]:** `AbstractCoreFieldType::component()` mengembalikan path view `custom.dynamic-forms.fields.*` yang tidak ada di `resources/views/components/custom/`; `FormBuilder.php:23` mengimpor `WithProgressiveDeferredLoad` tetapi view tidak pernah memanggil `wire:init="loadDataInit"`; `ExportFormSubmissionsJob` memakai PhpSpreadsheet in-memory alih-alih `StreamingXlsxWriter`; `FormSeeder` masih berisi slug domain lama `data-warga-pku` dan 8 duplikat kunci PHP array `'input_desc'`; `forms` -> `form_submissions` menggunakan `cascadeOnDelete()` (risiko hilang riwayat).

---

## 5. Dokumen Terkait
- [Workflow Extension (Phantom)](../ext-workflow/README.md)
- [Service Catalog Extension](../ext-service-catalog/README.md)
- [API Endpoints Catalog](../../api/endpoints.md)
- [Security Audit Findings](../../security/audit-findings.md)
