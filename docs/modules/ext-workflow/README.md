# Extension Module — Workflow (`workflow`)

> **Status Implementasi Terverifikasi: `Implemented` (Stage 4 + SOP Consolidation — `EXT_WORKFLOW_ENABLED=true` default)**
> Menggantikan status historis *phantom* pada baseline audit. Seluruh mesin state-machine polimorfik, 5 model Eloquent, transisi transaksional + SLA, integrasi `DynamicForms` & `ServiceCatalog` SOP (`ServiceStatusManager` + `FormSubmissions`), audit `STREAM_WORKFLOW`, dan policy telah dibangun penuh dan diverifikasi test + live Chrome DevTools QA. *(Catatan: komponen standalone `WorkflowStudio` di `/system/workflows` telah sengaja dihapus dan dikonsolidasikan langsung ke `ServiceStatusManager` & `WorkflowEngineService`.)*

---

## 1. Gambaran Umum & Kontrol 2-Lapis
- **Extension Class:** `app/Extensions/Workflow/WorkflowExtension.php` (`key = 'workflow'`, `featureFlagKey = 'module.workflow'`).
- **Tier 1 Toggle:** `EXT_WORKFLOW_ENABLED=true` di `config/platform.php`.
- **Tier 2 Feature Flag:** `module.workflow` di `iam_feature_flags`.
- **Migrasi:** `database/migrations/extensions/workflow/0001_01_11_000000_create_workflow_tables.php`, `2026_12_05_000011_add_sla_columns_to_workflow_tables.php`, `2026_12_05_000012_add_sop_flags_to_workflow_tables.php`, serta indeks komposit hot-path di `2026_12_05_000022_add_hot_path_composite_indexes.php` (**5 tabel:** `workflow_definitions`, `workflow_statuses`, `workflow_transitions`, `workflow_states`, `workflow_histories`).

---

## 2. Komponen Utama
- **Models:**
  - `app/Extensions/Workflow/Models/WorkflowDefinition.php`
  - `app/Extensions/Workflow/Models/WorkflowStatus.php`
  - `app/Extensions/Workflow/Models/WorkflowTransition.php`
  - `app/Extensions/Workflow/Models/WorkflowState.php`
  - `app/Extensions/Workflow/Models/WorkflowHistory.php`
- **Engine & Event:**
  - `app/Extensions/Workflow/Services/WorkflowEngineService.php` — inisialisasi state, eksekusi transisi transaksional (`lockForUpdate()`), guard role/permission, wajib catatan penolakan (*mandatory rejection note*), perhitungan jatuh tempo SLA (`due_at`), `seedDefaultApprovalTemplate()`, dan perekaman audit `SystemAuditLog::STREAM_WORKFLOW`.
  - `app/Extensions/Workflow/Events/WorkflowTransitioned.php` — event domain pasca-transisi untuk notifikasi & webhook.
- **Integrasi Kontrak:** mengonsumsi `app/Platform/Contracts/WorkflowSubjectContract.php` (terhubung ke `FormSubmission` dan `FormReportingService::aggregateWorkflowStatuses()`).
- **Policy & Permissions:** `app/Policies/WorkflowPolicy.php` (`workflow.view`, `workflow.manage`, `workflow.transition`).
- **Livewire UI (SOP Consolidation):** Tata kelola definisi SOP & transisi terintegrasi langsung di `app/Livewire/System/DinamisForm/Service/ServiceStatusManager.php` (`/system/dinamis-form/layanan/status-sop`) dan eksekusi transisi persetujuan pada `app/Livewire/Extensions/DynamicForms/FormSubmissions.php` (`/system/forms/{id}/submissions`) via `WorkflowEngineService::syncFormSopDefinition()` & `transition()`. *(Standalone `WorkflowStudio` dihapus sengaja dan diverifikasi oleh `Step5WorkflowEngineAndStudioTest`.)*

---

## 3. Pengujian & Verifikasi
- `tests/Feature/Stage4/Step5WorkflowEngineAndStudioTest.php` — mencakup siklus hidup polimorfik, guard otorisasi, mandatory rejection note, SLA overdue, audit `STREAM_WORKFLOW`, isolasi Tier-1, dan penghapusan standalone `WorkflowStudio`.
- `tests/Feature/Security/M5SopAndAuthHardeningTest.php` & `tests/Feature/Database/SopMigrationsAndHotPathIndexesTest.php` — memverifikasi scoping `form_id` / `#[Locked]` dan migrasi SOP + indeks komposit.

---

## 4. Dokumen Terkait
- [Modules Index](../README.md)
- [Dynamic Forms Extension](../ext-dynamic-forms/README.md)
- [Module Architecture](../../architecture/module-architecture.md)
- [Product Evolution Roadmap](../../roadmap/product-roadmap.md)
