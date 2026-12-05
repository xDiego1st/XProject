# Migration Strategy & Schema Consolidation

## 1. Analisis & Evaluasi Skema Lama
Folder `database/migrations/06_surveyor` sebelumnya berisi 48 file migrasi yang merefleksikan sejarah penambahan kolom tambal-sulam (`add_*`) dan duplikasi arsitektur antara `surveys` dan `forms`.

### Masalah Utama yang Diselesaikan:
1. **Duplikasi Skema**: `create_surveys_table` menduplikasi fungsi tabel `forms`, `form_sections`, `form_fields`, `form_answers`.
2. **Fragmentasi Kolom Pengguna**: Kolom profil user dipecah ke 3 migrasi terpisah (`add_additional_info_to_users`, `add_two_factor_columns_to_users_table`, `add_signature_path_to_users_table`).
3. **Pencemaran Spasial**: Kolom spasial dan verifikasi menempel langsung di `survey_answers`.
4. **Patch Berulang**: Kolom `kk_anggotas`, `media`, `notifications`, `cloud_storage_provider_settings`, dan `opd_data_sources` ditambahkan melalui migrasi `add_*` terpisah.

---

## 2. Konsolidasi Skema Final
Semua migrasi telah dirapikan ke struktur domain yang bersih dan dieksekusi secara berurutan:

| Domain | File Migrasi Final | Hasil / Cakupan |
|---|---|---|
| PostGIS Extension | `01_core/2013_06_05_000000_enable_postgis_extension_on_pgsql.php` | Mengaktifkan PostGIS di awal sebelum tabel spasial dibuat |
| Master Wilayah | `06_surveyor/2013_06_06_...` s/d `2013_06_08_...` | Master `provinsi`, `kabupaten`, `kecamatan`, `kelurahan` |
| IAM & Core Users | `01_core/2014_10_12_000000_create_users_table.php` | Menyatukan seluruh profil pengguna, wilayah, 2FA, dan digital signature |
| Dynamic Form Core | `05_features/2025_11_12_182512_create_dinamis_form_table.php` | Master `forms`, `form_sections`, `form_fields`, `form_answers` + functional JSONB indexes |
| Workflow Master | `05_features/2025_11_12_182513_create_form_statuses_table.php` | Master `form_statuses` & `form_status_transitions` |
| Form Extensions | `05_features/2025_11_12_182514_create_form_answer_extensions_tables.php` | `form_answer_locations`, `form_answer_workflow_states`, `form_answer_workflow_histories`, `form_anomaly_rules`, `form_answer_anomalies`, `data_import_batches` |
| Kependudukan | `06_surveyor/2025_11_17_214435_create_kks_table.php` | `kks`, `kk_anggotas` (lengkap dengan demografi & riwayat), `temporary_niks` |
| Kepemilikan Bangunan | `06_surveyor/2025_11_19_031726_...` & `031800_...` | `building_owners`, `building_owner_records` (relasi ke `form_answers`) |
| Blok Peta & Spasial | `06_surveyor/2025_12_03_021300_...` & `2025_12_06_181126_...` | `map_blocks` (GiST), `form_answer_blocks` |
| Batas Wilayah | `06_surveyor/2026_06_04_014433_create_kelurahan_boundaries_table.php` | Poligon batas kelurahan Kota Pekanbaru (GiST) |
| MVT Function | `06_surveyor/2025_12_03_063109_map_blocks_mvt.php` | Fungsi PostgreSQL MVT mengagregasi `form_answer_locations` |
| Materialized Views | `06_surveyor/2026_04_27_000001_...` | MV fakta dashboard & agregasi wilayah membaca `form_answers` |
| Log Verifikasi & Blok | `06_surveyor/2026_09_30_...` & `2026_10_05_...` | `kependudukan_verification_logs`, `kependudukan_block_logs` |
| Integrasi OPD | `06_surveyor/2027_07_01_000001_...` s/d `000005_...` | `opd_data_sources`, `integrasi_data_opd`, `integrasi_opd_search_index`, dll. |

---

## 3. Hasil Perbandingan Migrasi

| Aspek | Sebelum Rekonstruksi | Sesudah Rekonstruksi |
|---|---|---|
| Total File Migrasi | 114 | 87 |
| Migrasi Tambal-sulam (`add_*`) | 27 | 0 (Dihilangkan total / dikonsolidasi) |
| Tabel dengan prefix `survey_*` | 7 tabel (`surveys`, `survey_sections`, `survey_fields`, `survey_answers`, `survey_has_blocks`, `survey_answer_anomalies`, `survey_answer_changes`) | **0 (NOL)** |
| Tabel dengan prefix `form_*` | 5 tabel lama (sebagian terpisah) | **12 tabel lengkap** |
| PostGIS Initialization | Terlambat di `2025_12_03` | Di awal `2013_06_05` |
| `php artisan migrate:fresh` | Membutuhkan dependensi legacy | Berjalan lancar dari database kosong |
