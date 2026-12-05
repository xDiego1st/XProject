# Extension Module — Workflow (`workflow`) [NOT IMPLEMENTED / PHANTOM]

> **Status Implementasi Terverifikasi: `Not Implemented (Phantom / Schema & Contract Stub Only)`**
> Dokumen ini secara transparan mencatat ketidaksinkronan antara dokumentasi/skrip provisioning xProject (yang mengklaim adanya 11 ekstensi termasuk `workflow`) dengan kode sumber aktual (di mana `workflow` belum diimplementasikan).

---

## 1. Bukti Forensik Ketidaksinkronan (`11` vs `10` Ekstensi)

### A. Artefak yang ADA di Repositori
1. **Klaim di Dokumentasi & Provisioning CLI:**
   - `README.md:5,22,49,57,62,74,98,107,128` mencantumkan `workflow` (`EXT_WORKFLOW_ENABLED`) sebagai 1 dari 11 ekstensi bawaan.
   - `scripts/README.md`, `scripts/create-project.sh:81,99`, `scripts/lib/validation.sh:13`, `scripts/lib/identity_replacer.py:25-37`, `.env.example:107`, dan `app/Console/Commands/PlatformInitCommand.php:17-29,41` seluruhnya menyertakan `workflow` dan menulis `EXT_WORKFLOW_ENABLED=true|false` ke `.env`.
2. **Migrasi Database yang TIDAK PERNAH DIMUAT:**
   - `database/migrations/extensions/workflow/0001_01_11_000000_create_workflow_tables.php` mendefinisikan **5 tabel** (`workflow_definitions`, `workflow_statuses`, `workflow_transitions`, `workflow_states`, `workflow_histories`).
   - **Fakta Eksekusi:** `PlatformExtensionsServiceProvider::loadExtensionMigrations()` (`:67-81`) hanya memuat migrasi untuk kunci yang terdaftar dan aktif di `config/platform.php`. Karena `workflow` **tidak ada di `config/platform.php:59-100`**, ke-5 tabel ini **tidak pernah dibuat oleh `php artisan migrate`**.
3. **Kontrak, Permission, Audit & Template Stub:**
   - `app/Platform/Contracts/WorkflowSubjectContract.php` (diimplementasikan hanya oleh `App\Extensions\DynamicForms\Models\FormSubmission:22`).
   - Konstanta `SystemAuditLog::STREAM_WORKFLOW`, permission seeder `workflow.view`, `workflow.manage`, `workflow.transition`, grup IAM `workflow`, serta template notifikasi `workflow.transition_notified`.

### B. Artefak yang TIDAK ADA di Repositori (0% Implementasi Aplikasi)
- **Tidak ada** direktori `app/Extensions/Workflow/`.
- **Tidak ada** kelas `WorkflowExtension` (implementasi `PlatformExtensionContract`).
- **Tidak ada** entri `'workflow'` di `config/platform.php`.
- **Tidak ada** satupun Eloquent Model (`WorkflowDefinition`, `WorkflowStatus`, `WorkflowTransition`, `WorkflowState`, `WorkflowHistory`).
- **Tidak ada** Service/Engine transisi status, Policy, Route, Livewire UI, maupun item sidebar.

---

## 2. Risiko Runtime Akibat Referensi Menggantung (*Dangling References*)
- **`app/Livewire/Extensions/DynamicForms/FormSubmissions.php:10,396-404`:** mengimpor kelas non-eksis `App\Extensions\Workflow\Models\WorkflowState` dan memanggil `WorkflowState::query()` hanya dengan guard `Schema::hasTable('workflow_states')` (tanpa `class_exists()`). Jika seorang operator menjalankan migrasi `extensions/workflow` secara manual, halaman submissions akan langsung **fatal crash**.
- **`app/Extensions/DynamicForms/Models/FormSubmission.php:7,80-91`:** mengimpor `WorkflowState`, namun aman karena dilindungi `class_exists()`.
- **`app/Extensions/DynamicForms/Services/FormReportingService.php:127-130`:** `aggregateWorkflowStatuses()` berupa stub yang selalu mengembalikan `[]`.

---

## 3. Rekomendasi Keputusan Produk
Pilih salah satu dari dua jalur secara eksplisit pada Stage 2 Roadmap:
1. **Opsi A (Direkomendasikan untuk Platform Enterprise):** Bangun implementasi lengkap `app/Extensions/Workflow/` (`WorkflowExtension`, 5 model, `WorkflowEngineService`, `WorkflowPolicy`, UI studio & riwayat transisi) dan daftarkan di `config/platform.php`.
2. **Opsi B (Stabilisasi Cepat):** Hapus sementara `workflow` dari `PlatformInitCommand`, `scripts/*`, `.env.example`, seeder, dan jadikan `EXT_*_ENABLED` konsisten 10 ekstensi hingga mesin workflow siap dibangun.

---

## 4. Dokumen Terkait
- [Dynamic Forms Extension](../ext-dynamic-forms/README.md)
- [Feature Gap Analysis](../../roadmap/feature-gap-analysis.md)
- [Product Evolution Roadmap](../../roadmap/product-roadmap.md)
