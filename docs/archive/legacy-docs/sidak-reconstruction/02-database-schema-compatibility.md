# Database Schema Compatibility & Reconciliation Report: SIDAK

**Tanggal Pelaksanaan:** 2026-11-18  
**Status Rekonsiliasi:** Selesai & Terverifikasi (Zero Data Loss)

---

## 1. Prinsip Dasar Rekonsiliasi Skema

Dalam merekonstruksi SIDAK dari basis Project Starter Kit dan database Surveyor:
1. **Database Hasil Restore Surveyor adalah Sumber Kebenaran Tunggal** untuk seluruh entitas bisnis (`surveys`, `survey_answers`, `kks`, `kk_anggotas`, `map_blocks`, `kelurahan_boundaries`, `integrasi_data_opd`, dsb.) dan akun otentikasi (`users`, `roles`, `permissions`).
2. **Project Starter Kit adalah Fondasi Fitur Generik Tambahan** yang menyediakan infrastruktur IAM lanjut (`iam_*`), penyimpanan berkas awan (`cloud_storage_*`, `storage_*`), audit trail lanjutan, dan antarmuka modern.
3. Seluruh migrasi skema dijalankan dengan metode **Additive & Non-Destructive**.

---

## 2. Inventarisasi & Keputusan Skema Database

| Kelompok Objek | Sumber Utama | Tindakan Rekonsiliasi | Hasil di `db_sidak` |
|---|---|---|---|
| **Data Kependudukan & Bangunan** (`kks`, `kk_anggotas`, `temporary_niks`, `building_owners`, `building_owner_records`) | Surveyor | Preserve 100% (Tanpa modifikasi) | Seluruh 53,058 KK & 174,309 Anggota KK utuh |
| **Data Survey & Kuisioner** (`surveys`, `survey_sections`, `survey_fields`, `survey_answers`, `survey_answer_anomalies`, `survey_has_blocks`) | Surveyor | Preserve 100% | Seluruh 72,331 jawaban survey & 3,588 anomali utuh |
| **Data Geospasial & Batas Administrasi** (`provinsi`, `kabupaten`, `kecamatan`, `kelurahan`, `kelurahan_boundaries`, `map_blocks`, `spatial_ref_sys`) | Surveyor | Preserve 100% + PostGIS 3.6 | 83 batas kelurahan & 1,933 blok peta aktif |
| **Integrasi Eksternal OPD** (`integrasi_data_opd`, `integrasi_opd_search_index`, `opd_data_sources`, `opd_sync_runs`, `opd_callback_events`) | Surveyor | Preserve 100% | 9,264 data OPD & 27,669 index pencarian utuh |
| **Materialized Views & Database Views** (`mv_dashboard_data_warga_pku*`, `mv_survey_wilayah`, `mv_map_blocks_viewport`, `survey_points`) | Surveyor | Preserve 100% | 6 MV populated + 1 view aktif |
| **Custom PostgreSQL Functions** (`fn_calculate_age`, `fn_get_usia_range`, `map_blocks_mvt`) | Surveyor | Preserve 100% | Fungsi kalkulasi umur & Vector Tile MVT aktif |
| **Pengguna & Otorisasi** (`users`, `roles`, `permissions`, `model_has_roles`, `role_has_permissions`) | Surveyor | Preserve 100% + Additive Nullable column (`signature_path`) | 440 user & relasi otorisasi 100% identik |
| **IAM Lanjutan Starter Kit** (`iam_role_metadata`, `iam_permission_groups`, `iam_user_overrides`, `iam_user_scopes`, `iam_feature_flags`, dsb.) | Starter Kit | Additive Migration Baru | Tabel IAM terbentuk tanpa mengganggu tabel roles/permissions eksisting |
| **Penyimpanan Berkas** (`media`, `cloud_storage_*`, `storage_*`) | Keduanya | Additive Migration & Model ID polymorphic support (VARCHAR) | Kolom `model_id` mendukung string/int |
| **Log Aktivitas & Audit** (`user_activity_logs`, `advanced_audit_logs`, `security_events`) | Keduanya | Merge aman | Korelasi audit lintas modul |

---

## 3. Hasil Pengujian Migrasi (Disposable Staging -> Final DB)

Sesuai ketentuan, uji coba migrasi dilakukan terlebih dahulu pada database terisolasi `db_sidak_staging`:
1. Ditemukan potensi konflik kolom duplikat pada `2026_11_17_..._add_roles_and_rules_to_cloud_storage_provider_settings_table` karena versi sebelumnya sudah ada. Berhasil dimitigasi dengan pengamanan `Schema::hasColumn(...)`.
2. Seluruh migrasi dieksekusi dengan status `DONE`.
3. Validasi kriptografis hash pengguna sebelum dan sesudah migrasi menunjukkan hasil `True` (identik sempurna).
4. Migrasi kemudian diterapkan ke database target utama `db_sidak`.
