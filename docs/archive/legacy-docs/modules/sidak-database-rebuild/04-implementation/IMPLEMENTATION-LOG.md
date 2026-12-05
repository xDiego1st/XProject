# Implementation Log: SIDAK Database Rebuild & Architecture Refactoring

## 1. Overview & Timeline

| Tahapan | Deskripsi Pekerjaan | Status |
|---|---|---|
| **Phase 1: Audit** | Audit struktur tabel legacy, relasi, dependency code, dan backup PostgreSQL | Selesai |
| **Phase 2: Migrations** | Menghapus migrasi tabel `survey_*`, merancang ulang migrasi `form_*` + PostGIS | Selesai |
| **Phase 3: Models & Services**| Mengembangkan model universal di `app/Models/DinamisForm/`, service workflow, facades | Selesai |
| **Phase 4: ETL Migration** | Mengembangkan dan menjalankan `RestoreSurveyorDataCommand` (72,331 answers dimigrasi) | Selesai |
| **Phase 5: API & UI Parity** | Refactor controller, MV refresh, sidebar counter badge, Livewire views, PostGIS views | Selesai |
| **Phase 6: Testing & Quality** | Feature Parity Tests (11 tests) + Architectural Rebuild Tests (6 tests) = 17 tests PASS | Selesai |

---

## 2. Key Technical Milestones

### A. Migrasi Database Bersih (Zero `survey_*` Physical Tables)
1. Dibuat migrasi PostGIS awal: `database/migrations/01_core/2013_06_05_000000_enable_postgis_extension_on_pgsql.php`.
2. Dibuat migrasi Universal Dynamic Form:
   - `forms`, `form_sections`, `form_fields` pada `2025_11_12_182512_create_dinamis_form_table.php`.
   - `form_statuses`, `form_status_transitions` pada `2025_11_12_182513_create_form_statuses_table.php`.
   - `form_answers`, `form_answer_locations`, `form_answer_workflow_states`, `form_answer_anomalies`, `form_answer_workflow_histories` pada `2025_11_12_182514_create_form_answer_extensions_tables.php`.
   - `form_answer_blocks` pada `2025_12_06_181126_create_form_answer_blocks_table.php`.
3. Dihapus seluruh file migrasi duplikat atau usang di `database/migrations/06_surveyor/`.

### B. Relational PostgreSQL Views untuk Kompatibilitas Transparan
Dibuat migrasi view: `2026_11_19_230000_create_survey_compatibility_views.php`.
View ini memproyeksikan data dari tabel `form_*` ke nama tabel lama:
- `surveys` -> Memproyeksikan `forms`
- `survey_sections` -> Memproyeksikan `form_sections`
- `survey_fields` -> Memproyeksikan `form_fields`
- `survey_answers` -> Memproyeksikan `form_answers` digabung dengan `form_answer_locations` dan `form_answer_workflow_states`
- `survey_has_blocks` -> Memproyeksikan `form_answer_blocks`
- `survey_answer_anomalies` -> Memproyeksikan `form_answer_anomalies`

### C. Refactoring Kode Sumber
1. **API Controllers**:
   - `app/Http/Controllers/Api/SurveyController.php`: Mengganti pemanggilan `survey_answers.*` dengan `form_answers.*`, menghubungkan relasi `location` dan `workflowState`.
   - `app/Http/Controllers/Api/Maps/MapDataController.php`: Menyelaraskan query tabel blok ke `form_answer_blocks`.
   - `app/Http/Controllers/Api/GIS/MapV2Controller.php`: Mengarahkan viewport markers ke `form_answers` & `form_answer_workflow_states`.
2. **Services**:
   - `app/Services/MapBlockService.php`: Memperbarui query geojson dan intersect blok dengan `form_answer_locations`.
   - `app/Services/WorkflowService.php`: Mesin transisi dinamis berbasis konfigurasi status form, mendukung hak akses per role, audit trail immutable, dan validasi scope wilayah.
3. **Livewire & UI**:
   - `app/Livewire/Partials/SidebarCounterBadge.php`: Menangani model `FormAnswer` dan memetakan `status_survey` ke `workflowState.status_code`.
   - `resources/views/livewire/data/table-map-warga-list.blade.php`: Memastikan decode JSON aman untuk tipe data array maupun string di PHP 8.5.
   - `resources/views/livewire/data/table-survey-anomaly-list.blade.php`: Memastikan penanganan anomali aman dan menggunakan relasi universal.
