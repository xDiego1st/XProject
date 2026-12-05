# 14. Acceptance Criteria — Kriteria Keberhasilan Implementasi

Implementasi Population Data Hub dinyatakan **SELESAI & SIAP PRODUKSI** apabila seluruh kriteria terukur berikut terpenuhi dan terverifikasi lewat automated test serta audit SQL.

---

## 1. Kriteria Integritas Database & Migrasi Data

- [ ] **AC-DB-01 (Zero Data Loss):** Jumlah `form_answers` aktif (71.424) dan soft-deleted (907), `kks` (53.058), `media` (151.044), dan `integrasi_data_opd` (9.264) tidak berkurang satu baris pun selama dan setelah migrasi.
- [ ] **AC-DB-02 (Golden Master Completeness & Blind Index):** 100% NIK unik aktif dari `kk_anggotas` (173.188) tercatat pada tabel `persons` dengan `primary_nik` terenkripsi AES-256, `primary_nik_hash` HMAC-SHA256 (0 duplikasi aktif non-temporary), dan `primary_nik_masked`. Sementara 41 NIK OPD `NOT_EXIST` tercatat sebagai `match_status = 'unmatched'` di `opd_person_matches` (tidak membuat stub `persons` sebelum disurvei).
- [ ] **AC-DB-03 (Referential Integrity):** `0` baris `kk_anggotas` dengan `person_id IS NULL`; `0` baris `integrasi_data_opd` dengan `person_id IS NULL`; `0` baris `form_answer_locations` aktif dengan `building_id IS NULL`.
- [ ] **AC-DB-04 (Building Ownership Recovery):** Seluruh record survei yang memiliki `informasi_bangunan.nik_kepemilikan_bangunan` (24.878) atau `nama_kepemilikan_bangunan` (30.465) berhasil terisi pada `building_ownerships` dan tertaut ke `persons.id` bila NIK cocok.
- [ ] **AC-DB-05 (Date & Sparse Data Resilience):** 100% `tgl_lahir` valid (`DD-MM-YYYY` & `YYYY-MM-DD`) terkonversi menjadi tipe `DATE`; 7 record format tak standar tidak menggagalkan migrasi dan tersimpan utuh di `persons.birth_date_raw`. Seluruh 76 item `riwayat_sertifikasi` (baik versi `penerbit`/`tahun` maupun `lembaga_penerbit`/`tahun_terbit`) termigrasi lengkap ke `person_credentials`.
- [ ] **AC-DB-06 (Eliminasi Redundansi `survey_answer_id`):** Pada akhir Phase 8, kolom `survey_answer_id` sudah dihapus dari `kk_anggotas` dan `integrasi_opd_search_index`, constraint `uq_opd_search_entry` & `idx_opd_search_lookup` menggunakan `form_answer_id`, dan `grep -rn "kk_anggotas\.survey_answer_id\|oidx\.survey_answer_id" app/` menghasilkan **0 kecocokan**.

---

## 2. Kriteria Sinkronisasi & Histori Temporal

- [ ] **AC-SYNC-01 (Idempotensi):** Menjalankan `PopulationSyncService::sync($answer)` berulang kali pada `FormAnswer` yang sama menghasilkan jumlah record identik di seluruh tabel domain dan tercatat skip oleh `payload_hash` pada `survey_sync_logs`.
- [ ] **AC-SYNC-02 (Domicile Move & History Integrity):** Ketika NIK yang sudah terdata di survei A kembali didata di survei B (pindah alamat), `person_domicile_histories` menutup domisili A (`is_current = false`) dan membuka domisili B (`is_current = true`), `buildings.occupant_count` di kedua bangunan ter-update akurat, dan JSON `form_answers.answers` survei A tetap konsisten dengan perilaku eksisting untuk kompatibilitas MV.
- [ ] **AC-SYNC-03 (Upgrade NIK Sementara):** Mengubah NIK sementara (`00...`) menjadi NIK 16 digit resmi memperbarui `persons.primary_nik`, menyimpan NIK lama sebagai `superseded` di `person_identifiers`, dan melakukan merge otomatis bila NIK resmi sudah eksis dari sumber OPD.
- [ ] **AC-SYNC-04 (Dynamic Multi-OPD Versioning & Facets):** Re-sync/re-import dengan `payload_hash` sama tidak membuat baris baru di `opd_dataset_record_histories`; perubahan nilai otomatis menyimpan versi baru dengan `diff_summary` dan memperbarui `integrasi_opd_search_index` untuk field berflag `is_searchable_facet = true`.
- [ ] **AC-SYNC-05 (Retry & Reconciliation):** Simulasi error DB/timeout saat sync mencatat `status = 'failed'` di `survey_sync_logs` / `opd_ingestion_batches`, mempertahankan data eksisting tanpa menghapusnya, dan berhasil dipulihkan otomatis oleh mekanisme retry.

---

## 2.5 Kriteria Uji Arsitektur Dynamic Multi-OPD & Multi-Dataset (10 Skenario Wajib)

- [ ] **AC-OPD-01 (Multi-Dataset per OPD):** 1 OPD (`bapenda`) dapat memiliki ≥ 5 dataset berbeda dengan skema kolom berbeda yang dikelola independen.
- [ ] **AC-OPD-02 (Hybrid Channel dalam 1 OPD):** Dalam 1 OPD yang sama, Dataset A berjalan via API dan Dataset B berjalan via Excel Import, keduanya masuk ke `opd_ingestion_batches` & `opd_dataset_records`.
- [ ] **AC-OPD-03 (Zero-DDL Dataset Onboarding):** Administrator dapat mendaftarkan OPD baru dan dataset baru via UI tanpa migrasi database baru dan tanpa perubahan source code.
- [ ] **AC-OPD-04 (Schema Evolution Non-Destructive):** Mengubah skema dataset dari 10 kolom (`v1`) menjadi 15 kolom (`v2`) tidak merusak data `v1` yang sudah terimport, dan mendukung reprocessing opsional dari `raw_payload`.
- [ ] **AC-OPD-05 (Cross-OPD NIK Matching):** 1 penduduk (`persons.id`) yang muncul pada 8 dataset dari 5 OPD berbeda tertaut melalui `opd_person_matches` tanpa menggandakan entitas `persons`.
- [ ] **AC-OPD-06 (Dataset Tanpa NIK):** Dataset dengan `has_nik_attribute = false` dapat diimport (API/Excel), disimpan di `opd_dataset_records` (`match_status = 'not_applicable'`), dan dieksplorasi penuh di Dataset Explorer tanpa memaksa kolom NIK.
- [ ] **AC-OPD-07 (Idempotent Re-Import Excel):** Mengupload file Excel yang sama 2x terdeteksi via `source_file_hash` dan tidak menimbulkan duplikasi pada `opd_dataset_records`.
- [ ] **AC-OPD-08 (Change History & Provenance):** Pengiriman ulang record yang sama dengan atribut berubah menghasilkan versi baru di `opd_dataset_record_histories` lengkap dengan `batch_id`, `schema_id`, dan `diff_summary`.
- [ ] **AC-OPD-09 (API Failure Resilience):** Simulasi API timeout / HTTP 500 memicu Circuit Breaker & retry, mencatat kegagalan di `opd_ingestion_batches`, dan **tidak menghapus** record eksisting di `opd_dataset_records`.
- [ ] **AC-OPD-10 (Ambiguity & Conflict Protection):** Record dengan NIK konflik/ambigu ditandai `match_status = 'ambiguous'` di `opd_person_matches` + tiket di `person_data_conflicts` tanpa merusak relasi `persons` eksisting.

---

## 3. Kriteria Kompatibilitas Fungsional & API

- [ ] **AC-FUNC-01 (Mobile API Contract):** Seluruh endpoint API mobile (`/api/surveys/*`, `/api/*/kk-list`, `/api/maps/*`, `/api/external-maps/*`, `/api/map-v2/*`) lulus regression test dengan struktur JSON response 100% kompatibel.
- [ ] **AC-FUNC-02 (GIS & PostGIS Integrity):** Peta MVT (`map_blocks_mvt`), viewport marker, pencarian warga di peta, dan filter facet OPD (`pbb_status`, `has_tunggakan`) berjalan tanpa error dan tanpa degradasi akurasi spasial.
- [ ] **AC-FUNC-03 (Dashboard Parity):** Total bangunan, KK, dan penduduk pada Dashboard Utama & Summary Warga cocok 100% terhadap hasil audit rekonsiliasi.
- [ ] **AC-FUNC-04 (Scheduler Task V.1.0):** Seluruh proses backfill, rekonsiliasi, dan bulk action massal berjalan asinkron via `TrackedJob`, menampilkan progress bar `<x-custom.job-progress-overlay />`, dan tercatat di `scheduled_task_logs`.

---

## 4. Kriteria Performa, Keamanan & Rollback

- [ ] **AC-PERF-01:** Pencarian penduduk berdasarkan `primary_nik` atau `no_kk` merespons < 50ms (Index Scan, bukan Seq Scan, terverifikasi lewat `EXPLAIN ANALYZE`).
- [ ] **AC-PERF-02:** Penyimpanan 1 survei baru (termasuk `PopulationSyncService::sync`) selesai dalam < 200ms p95.
- [ ] **AC-SEC-01:** User `ADMIN-KELURAHAN` dan `ADMIN-KECAMATAN` hanya dapat mengakses `persons`, `kks`, dan `buildings` dalam scope `kelurahan_id`/`kecamatan_id` miliknya (terverifikasi lewat feature test negatif lintas wilayah → HTTP 403 / empty result).
- [ ] **AC-SEC-02:** Endpoint peta publik tidak pernah membocorkan NIK, No KK, atau No HP; seluruh akses unmasked PII & export PII tercatat di `user_activity_logs`; log aplikasi tidak pernah mencetak NIK mentah.
- [ ] **AC-ROLLBACK-01:** Simulasi rollback di staging (mematikan `POPULATION_HUB_SYNC_ENABLED`) terbukti mengembalikan aplikasi beroperasi penuh tanpa kehilangan data.
