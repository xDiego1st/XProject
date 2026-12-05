# Backup Restore & Data Migration Guide

## 1. Sumber Data & Lingkungan
- File Dump: `backup_db_surveyor.dump` (PostgreSQL Custom Dump)
- Database Staging: `db_sidak_staging` (Restore aktif dari dump)
- Database Target: `db_sidak` (Database lokal runtime Laravel)

> [!CAUTION]
> DILARANG melakukan operasi destruktif (`DROP`, `TRUNCATE`, `pg_restore --clean`) terhadap database `db_sidak_staging` maupun memodifikasi file `backup_db_surveyor.dump`.

---

## 2. Perintah Pemulihan & Migrasi Data

Proses migrasi dan transformasi dijalankan menggunakan Artisan command terintegrasi:

```bash
# 1. Menjalankan Dry-Run (Pemeriksaan Skema & Simulasi Jumlah Data)
php artisan sidak:restore-surveyor --dry-run

# 2. Menjalankan Migrasi Data Aktual
php artisan sidak:restore-surveyor

# 3. Menjalankan Ulang dengan Mode Paksa (Idempotent Overwrite / Sync)
php artisan sidak:restore-surveyor --force
```

---

## 3. Tahapan Eksekusi Otomatis Command
1. **Pre-flight Safety Check**:
   - Memastikan koneksi database target adalah `db_sidak` dan BUKAN production atau staging.
   - Memastikan database sumber `db_sidak_staging` dapat diakses secara read-only.
   - Menghitung SHA-256 checksum dari `backup_db_surveyor.dump`.
2. **Pembuatan Batch Record**:
   - Mencatat entri baru pada tabel `data_import_batches` dengan status `processing`.
3. **Migrasi Entitas Inti**:
   - Migrasi User & Role (tanpa mengubah password hash).
   - Migrasi Wilayah Administrasi.
   - Migrasi Struktur Dynamic Form (`forms`, `form_sections`, `form_fields`).
   - Inisialisasi Status Form & Transisi SOP.
4. **Transformasi Data Jawaban**:
   - Memindahkan data `survey_answers` ke `form_answers`.
   - Mengisi `form_answer_locations`.
   - Mengisi `form_answer_workflow_states`.
   - Mengekstrak riwayat tindakan audit dari JSON `logs` ke `form_answer_workflow_histories`.
5. **Migrasi Data Terkait**:
   - `kks` dan `kk_anggotas` (sinkronisasi ID jawaban).
   - `map_blocks` dan `form_answer_blocks`.
   - `form_answer_anomalies`.
   - Pembaruan polymorphic `media` dan `advanced_audit_logs`.
   - Integrasi OPD (`integrasi_data_opd`, `integrasi_opd_search_index`).
6. **Refresh Materialized Views**:
   - Me-refresh `mv_dashboard_data_warga_pku_*`, `mv_survey_wilayah`, dan `mv_map_blocks_viewport`.
7. **Pencatatan Hasil & Validasi**:
   - Menghitung jumlah record sumber vs target.
   - Memperbarui status batch menjadi `completed`.
