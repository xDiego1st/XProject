# 10. Migration Strategy — Migrasi Bertahap, Zero Data Loss & Penghapusan `survey_answer_id`

> **Prinsip Mutlak:** Database produksi berisi **72.331** survei, **53.058** KK, **174.309** anggota KK, dan **9.264** data integrasi OPD. Tidak boleh ada *destructive migration* tanpa backup terverifikasi, validasi 100%, dan prosedur rollback.

---

## Tahap A — Persiapan & Pra-Audit (Zero Schema Change)

1. **Full Database Backup & Snapshot:**
   - Lakukan `pg_dump -Fc` penuh (skema + data + PostGIS) dan verifikasi restore pada database staging terpisah.
2. **Pembersihan & Audit Anomali Data Eksisting (Read-Only Report terlebih dahulu):**
   - **17 NIK duplikat aktif** di `kk_anggotas` (34 baris, semua pada `kk_id` & `form_answer_id` yang sama): identifikasi baris duplikat untuk deduplikasi deterministik (pertahankan baris `id` terbesar/terbaru, arsipkan yang lama).
   - **76 baris `kk_anggotas` dengan `form_answer_id IS NULL`** (`17` aktif, `59` soft-deleted): verifikasi asal-usul (berasal dari orphan cleanup `SyncKKFromSurveyAnswer`); saat backfill ke `persons`, tetap diproses ke `persons` dengan `person_domicile_histories.event_type = 'moved_out'` / historis.
   - **7 baris `tgl_lahir` non-standar** dan **1 NIK non-16 digit**: catat di laporan pra-migrasi; ditangani aman oleh parser (`birth_date_raw` & `nik_verification_status = 'invalid_format'`).
   - **62 `kks` dengan `no_kk` != 16 digit**: ditandai `is_kk_temporary = true`.
3. **Bekukan Sementara `survey:sync-kk --fresh`:**
   - Pastikan tidak ada jadwal cron atau admin yang menjalankan `ResetAndSyncKkJob` / `survey:sync-kk --fresh` selama proses migrasi berlangsung.

---

## Tahap B — Penambahan Struktur (Additive / Expand Only — Zero Downtime)

Seluruh migrasi pada tahap ini bersifat **100% aditif** (tidak menghapus kolom/tabel dan tidak mengubah tipe kolom eksisting):

1. **Buat 20 tabel baru:** `persons`, `person_identifiers`, `person_contacts`, `person_educations`, `person_employments`, `person_credentials`, `buildings`, `building_ownerships`, `person_domicile_histories`, `opds`, `opd_datasets`, `opd_dataset_connections`, `opd_dataset_schemas`, `opd_dataset_fields`, `opd_ingestion_batches`, `opd_dataset_records`, `opd_dataset_record_histories`, `opd_person_matches`, `person_data_conflicts`, `survey_sync_logs`.
2. **Alter tabel eksisting (hanya `ADD COLUMN NULLABLE` & `CREATE INDEX CONCURRENTLY`):**
   - `form_answer_locations`: tambah `building_id BIGINT NULL REFERENCES buildings(id)`.
   - `kks`: tambah `is_kk_temporary`, `head_of_household_person_id`, `head_presence_status`, `status`, `deleted_at`.
   - `kk_anggotas`: tambah `person_id`, `building_id`, `kecamatan_id`, `kelurahan_id`, `is_current`, `membership_status`, `effective_from`, `effective_to`.
   - `integrasi_data_opd`: tambah `person_id`, `dataset_id`, `payload_hash`.
   - `integrasi_opd_search_index`: tambah `person_id`, `dataset_id`, `record_id`.
3. **Verifikasi Dual-Column Sync sebelum Cutover:**
   - Pastikan setiap kode yang masih menulis ke `kk_anggotas` atau `integrasi_opd_search_index` selalu mengisi `form_answer_id` (perbaiki `SyncKKFromSurveyAnswer` & `OpdFilterIndexerService`).

---

## Tahap C — Backfill Data Lama (Idempotent Chunked Pipeline)

Dijalankan melalui Artisan command berbasis `TrackedJob` (Scheduler Task V.1.0, chunk 500, resumable, logged ke `scheduled_task_logs`):

1. **Step C.1 — Backfill `buildings` & `building_ownerships` dari `form_answers` (72.331 rows):**
   - Ekstrak `informasi_alamat` + `informasi_bangunan` + `form_answer_locations` → buat 1 record `buildings` per `form_answers` unik, update `form_answer_locations.building_id`.
   - Ekstrak `informasi_bangunan.nik_kepemilikan_bangunan` & `nama_kepemilikan_bangunan` (24.878–30.465 record) → isi `building_ownerships`.
2. **Step C.2 — Backfill `persons`, `person_identifiers`, `person_contacts`, `person_educations`, `person_employments`, `person_credentials`:**
   - Proses seluruh `kk_anggotas` (174.309 rows, termasuk 17 duplikat yang di-dedup by `nik`), buat 1 Golden Record di `persons` per NIK unik (`173.188` aktif + soft-deleted unik).
   - Update `kk_anggotas.person_id`, `kk_anggotas.building_id`, `kk_anggotas.kecamatan_id`, `kk_anggotas.kelurahan_id`.
   - Migrasi `kk_anggotas.riwayat_menetap` JSONB (173.308 entri) ke `person_domicile_histories`.
   - Update `kks.head_of_household_person_id`, `kks.head_presence_status`, `kks.is_kk_temporary`.
3. **Step C.3 — Backfill Dynamic Multi-OPD & Multi-Dataset (`opd_data_sources` & `integrasi_data_opd` → `opds`, `opd_datasets`, `opd_dataset_records`, `opd_person_matches`):**
   - Migrasikan 2 sumber eksisting pada `opd_data_sources`:
     - `bapenda-nop` (`id=1`, API) → `opds (code='bapenda')` + `opd_datasets (code='bapenda_objek_pbb', channel='api', has_nik_attribute=true)` + `opd_dataset_connections` (salin `auth_credentials` terenkripsi) + `opd_dataset_schemas (version=1)` + `opd_dataset_fields`.
     - `dinkes-kesehatan` (`id=4`, EXCEL) → `opds (code='dinkes')` + `opd_datasets (code='dinkes_kesehatan', channel='excel', has_nik_attribute=true)` + `opd_dataset_schemas (version=1)` + `opd_dataset_fields`.
   - Migrasikan seluruh **9.264** baris `integrasi_data_opd` ke `opd_dataset_records` (`raw_payload` & `mapped_payload`) + versi awal di `opd_dataset_record_histories` dalam satu `opd_ingestion_batches (trigger_type='reprocess')`.
   - Jalankan `NikMatchingService` ke `opd_person_matches` menggunakan blind index `extracted_nik_hash = persons.primary_nik_hash`: 9.223 NIK Bapenda tertaut ke `persons` (`matched`), sedangkan 41 NIK `NOT_EXIST` tetap tercatat sebagai `unmatched` di `opd_person_matches` (tidak membuat stub `persons` sebelum disurvei).
   - Setelah 100% data terverifikasi, ganti tabel fisik `integrasi_data_opd` menjadi **PostgreSQL Compatibility VIEW** yang membaca langsung dari `opd_dataset_records` + `opd_datasets` + `opd_person_matches` (tanpa dual-write).
   - Tautkan `integrasi_opd_search_index.person_id`, `dataset_id`, `record_id`, dan `nik_hash`.
4. **Step C.4 — Catat `survey_sync_logs`:**
   - Setiap `form_answer_id` yang sukses di-backfill dicatat di `survey_sync_logs` (`status = 'completed'`, `payload_hash`). Baris gagal dicatat dengan `status = 'failed'` untuk investigasi tanpa menghentikan batch.

---

## Tahap D — Validasi & Rekonsiliasi Data (Gate Wajib Sebelum Cutover)

Seluruh query validasi berikut WAJIB menghasilkan **0 anomali kritis** sebelum lanjut ke Tahap E:

| No | Cek Validasi | Target Lulus |
|---|---|---|
| 1 | `COUNT(form_answers aktif)` == `COUNT(buildings aktif)` == `COUNT(form_answer_locations WHERE building_id IS NOT NULL)` | 100% cocok (71.424) |
| 2 | `COUNT(kk_anggotas WHERE person_id IS NULL)` | **0** |
| 3 | `COUNT(DISTINCT nik aktif di kk_anggotas)` == `COUNT(persons WHERE is_surveyed = true AND deleted_at IS NULL)` | 100% cocok (173.188) |
| 4 | Duplikasi `primary_nik` aktif non-temporary pada `persons` | **0** |
| 5 | `COUNT(integrasi_data_opd WHERE person_id IS NULL)` | **0** |
| 6 | `COUNT(kk_anggotas WHERE form_answer_id IS DISTINCT FROM survey_answer_id)` | **0** |
| 7 | `COUNT(integrasi_opd_search_index WHERE form_answer_id IS DISTINCT FROM survey_answer_id)` | **0** |
| 8 | Parity check metrik dashboard lama (MV) vs query baru (`persons`, `kks`, `buildings`) | Selisih = 0 |

---

## Tahap E — Cutover & Penghapusan Struktur Lama (Contract Phase)

### E.1 Dual-Write & Gradual Read Cutover
1. Aktifkan `PopulationSyncService` pada 4 titik tulis (`SurveyController`, `PageFormSurveyAnswer`, `PageDetailBlokSurvey`, `ModalPendataanKeluarga`) dengan tetap mengisi kolom transisi di `kk_anggotas`.
2. Refaktor seluruh **18 file aplikasi** yang mereferensikan `survey_answer_id` menjadi `form_answer_id` (pertahankan key JSON `'survey_answer_id'` di response API mobile `KKController` sebagai alias output agar aplikasi mobile tidak pecah).
3. Alihkan modul baca secara bertahap (OPD Inspector → Pencarian Penduduk → Tabel Warga → Dashboard → Peta GIS → Exports).

### E.2 Prosedur Aman Penghapusan Kolom `survey_answer_id` & Tabel Kosong
Hanya dieksekusi setelah 7–14 hari operasional stabil tanpa error query `survey_answer_id` di log aplikasi:
1. **Pada `kk_anggotas`:**
   - Verifikasi `SELECT COUNT(*) FROM kk_anggotas WHERE form_answer_id IS NULL AND survey_answer_id IS NOT NULL` = 0.
   - `DROP INDEX IF EXISTS kk_anggotas_survey_answer_id_index;`
   - `ALTER TABLE kk_anggotas DROP COLUMN survey_answer_id;`
2. **Pada `integrasi_opd_search_index`:**
   - Verifikasi `form_answer_id` terisi 100%.
   - Drop & recreate `uq_opd_search_entry` dan `idx_opd_search_lookup` menggunakan `form_answer_id`.
   - `DROP INDEX IF EXISTS integrasi_opd_search_index_survey_answer_id_index;`
   - `ALTER TABLE integrasi_opd_search_index DROP COLUMN survey_answer_id;`
3. **Pada `building_owners` & `building_owner_records`:**
   - Verifikasi kedua tabel masih 0 baris dan tidak lagi direferensikan di kode.
   - `DROP TABLE IF EXISTS building_owner_records; DROP TABLE IF EXISTS building_owners;`

---

## Prosedur Rollback

- **Rollback Tahap B–D:** Cukup nonaktifkan feature flag `POPULATION_HUB_SYNC_ENABLED=false`. Aplikasi kembali 100% menggunakan jalur lama (`SurveyHelper` + `kk_anggotas`) tanpa kehilangan 1 baris data pun karena tabel eksisting tidak diubah destruktif.
- **Rollback Tahap E (Jika Terjadi Regresi Pasca-Cutover):** Kembalikan feature flag read ke jalur lama; jika kolom `survey_answer_id` sudah terlanjur di-drop, dapat dipulihkan dalam hitungan detik dengan `ADD COLUMN survey_answer_id BIGINT` + `UPDATE ... SET survey_answer_id = form_answer_id`.
