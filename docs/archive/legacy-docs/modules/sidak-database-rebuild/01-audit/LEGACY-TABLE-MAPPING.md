# Legacy Table Mapping to Final Form Architecture

## 1. Matriks Keputusan Tabel Utama

| Tabel Lama (Legacy) | Keputusan | Tabel Tujuan (Final) | Strategi & Transformasi |
|---|---|---|---|
| `surveys` | Migrasi & Konsolidasi | `forms` | Transformasi: copy record id=1 `data-warga-pku` ke `forms` |
| `survey_sections` | Migrasi & Konsolidasi | `form_sections` | Transformasi: ganti `survey_id` -> `form_id`, preserve ID & urutan |
| `survey_fields` | Migrasi & Konsolidasi | `form_fields` | Mapping kolom: `survey_section_id` -> `form_section_id`, `key` -> `field_key`, `nama_input` -> `input_name`, `tipe_input` -> `input_type`, `tipe_field` -> `field_type`, `desc_field` -> `input_desc`, `json_data_select` -> `options` |
| `survey_answers` (Core Data) | Migrasi & Dekomposisi | `form_answers` | Simpan kolom generik: `id`, `form_id` (dari `survey_id`), `created_by`, `answers`, `logs`, timestamps, `deleted_at` |
| `survey_answers` (Spatial Data) | Migrasi & Pemisahan | `form_answer_locations` | Ekstrak kolom spasial: `form_answer_id`, `form_id`, `kelurahan_id`, `kecamatan_id`, `koordinat`, `point_koordinat`, `rw`, `rt`, `alamat` |
| `survey_answers` (Workflow Status) | Migrasi & Pemisahan | `form_answer_workflow_states` | Ekstrak status saat ini: `form_answer_id`, `form_id`, `status_code`, `status_key`, `is_rejected`, `rejection_note`, `rejection_stage`, `last_actor_id` |
| `survey_answers.logs` (Workflow History) | Migrasi & Dekomposisi | `form_answer_workflow_histories` | Parse array JSON `logs` menjadi baris-baris riwayat aksi audit workflow |
| `survey_has_blocks` | Migrasi & Generalisasi | `form_answer_blocks` | Mapping: `survey_answer_id` -> `form_answer_id`, `survey_id` -> `form_id`, `map_block_id` |
| `survey_answer_anomalies` | Migrasi & Generalisasi | `form_answer_anomalies` | Mapping: `survey_answer_id` -> `form_answer_id`, `kelurahan_id`, `detected_kelurahan_id`, `reason`, `is_ignored`, `point_koordinat` |
| `survey_answer_changes` | Dihapus | - | Ditinggalkan total (0 record pada database lama, tidak ada dependensi fungsional) |

## 2. Matriks Keputusan Tabel Dependen & Wilayah

| Tabel Lama | Keputusan | Tabel Tujuan | Strategi & Transformasi |
|---|---|---|---|
| `kk_anggotas` | Migrasi & Update FK | `kk_anggotas` | Relasi `survey_answer_id` tetap valid karena ID pada `form_answers` identik dengan `survey_answers` |
| `kks` | Migrasi Langsung | `kks` | Copy data langsung (53,058 baris) |
| `map_blocks` | Migrasi Langsung | `map_blocks` | Copy data geometri poligon langsung (1,933 baris) |
| `kelurahan_boundaries` | Migrasi Langsung | `kelurahan_boundaries` | Copy data batas wilayah kelurahan langsung (83 baris) |
| `provinsi` | Migrasi Langsung | `provinsi` | Copy data langsung (38 baris) |
| `kabupaten` | Migrasi Langsung | `kabupaten` | Copy data langsung (514 baris) |
| `kecamatan` | Migrasi Langsung | `kecamatan` | Copy data langsung (6,709 baris) |
| `kelurahan` | Migrasi Langsung | `kelurahan` | Copy data langsung (83,282 baris) |
| `media` | Migrasi & Update Model | `media` | Update polymorphic `model_type` dari `App\Models\SurveyAnswer` -> `App\Models\DinamisForm\FormAnswer` (151,044 baris) |
| `advanced_audit_logs` | Migrasi & Update Model | `advanced_audit_logs` | Update polymorphic `auditable_type` dari `App\Models\SurveyAnswer` -> `App\Models\DinamisForm\FormAnswer` (108,433 baris) |
| `integrasi_data_opd` | Migrasi Langsung | `integrasi_data_opd` | Copy data rekonsiliasi OPD (9,264 baris) |
| `integrasi_opd_search_index` | Migrasi & Update FK | `integrasi_opd_search_index` | Copy data index pencarian (27,669 baris) |
| `opd_data_sources` | Migrasi Langsung | `opd_data_sources` | Copy konfigurasi sumber API (2 baris) |
| `users` | Migrasi Utuh | `users` | Pertahankan seluruh 440 user beserta password hash bcrypt asli tanpa reset |
| `roles` & `permissions` | Migrasi Utuh | `roles`, `permissions`, `model_has_roles`, `role_has_permissions` | Pertahankan RBAC Spatie utuh |
| `web_settings` | Migrasi Langsung | `web_settings` | Copy konfigurasi aplikasi web (23 baris) |
