# Database Restore Report: SIDAK Reconstruction

**Tanggal Pelaksanaan:** 2026-11-18  
**Status Integritas:** Berhasil & Tervalidasi (100% Data Utama Utuh)

---

## 1. Metadata File Backup & Sumber

- **File Backup Sumber:** `backup_db_surveyor.dump`
- **Lokasi Sumber:** `/Users/rasyidabdulhalim/Herd/STARTER/backup_db_surveyor.dump`
- **Format File:** PostgreSQL Custom Archive (v1.15-0, pg_dump format, compressed)
- **Ukuran File:** 279 MB (292,306,120 bytes)
- **Checksum SHA-256:** `f4940694d19c8d861094018a067743c5870e9627ab6e886f4579cbf95a10d3bc`
- **TOC Entries:** 639 entri TOC

---

## 2. Lingkungan Database Target

- **Database Target:** `db_sidak` (Lokal sesuai konfigurasi `.env`)
- **Host / Port:** `127.0.0.1:5432`
- **Database Driver:** `pgsql`
- **PostgreSQL Version:** `PostgreSQL 18.1 (Homebrew) on aarch64-apple-darwin24.6.0`
- **PostGIS Version:** `3.6.1 (USE_GEOS=1, USE_PROJ=1, USE_STATS=1)`
- **Ekstensi Terpasang:**
  - `postgis` (v3.6.1)
  - `pg_trgm` (v1.6)

---

## 3. Prosedur Keamanan & Backup Pre-Restore

Sesuai SOP rekonstruksi database yang aman:
1. Dilakukan pembuatan cadangan penuh database `db_sidak` eksisting sebelum proses restore:
   - File: `backups/pre-restore-dbsidak-20261118-173854.dump`
   - Ukuran: 274 KB
   - Checksum SHA-256: `0c3c0b217ee5aae78cb5ad8fd36fe34f82336f3e0a314c7c2eaf65817ede22f3`
2. Dilakukan uji coba restore isolasi ke database staging lokal: `db_sidak_staging`.
3. Setelah hasil staging tervalidasi 100%, dilakukan eksekusi restore final ke database utama `db_sidak`.

---

## 4. Hasil Inventarisasi Objek Database `db_sidak`

| Jenis Objek | Jumlah | Keterangan |
|---|---|---|
| **Base Tables** | 64 | Seluruh tabel bisnis, kependudukan, spasial, dan audit |
| **Materialized Views** | 6 | Seluruh MV terisi (`ispopulated = t`) |
| **Views Standar** | 3 | `survey_points`, `geometry_columns`, `geography_columns` |
| **Custom Functions** | 3 | `fn_calculate_age`, `fn_get_usia_range`, `map_blocks_mvt` |
| **Geometry Columns** | 5 | Kolom spasial aktif (SRID 4326 & SRID 0) |

### Daftar Materialized Views
1. `mv_dashboard_data_warga_pku`
2. `mv_dashboard_data_warga_pku_facts_answer`
3. `mv_dashboard_data_warga_pku_facts_warga`
4. `mv_dashboard_data_warga_pku_wilayah`
5. `mv_survey_wilayah`
6. `mv_map_blocks_viewport`

---

## 5. Verifikasi Integritas Data Utama

| Entitas Data | Nama Tabel | Jumlah Baris (Row Count) | Status Integritas |
|---|---|---|---|
| **Pengguna Aplikasi** | `users` | 440 | 100% Identik |
| **Hak Akses & Role** | `roles` | 8 | 100% Identik |
| **Hak Akses Permission** | `permissions` | 17 | 100% Identik |
| **Penetapan Role User** | `model_has_roles` | 440 | 100% Identik |
| **Penetapan Hak Akses Role** | `role_has_permissions` | 76 | 100% Identik |
| **Kartu Keluarga (KK)** | `kks` | 53,058 | 100% Utuh |
| **Anggota Keluarga** | `kk_anggotas` | 174,309 | 100% Utuh |
| **Data Survey** | `surveys` | 1 | 100% Utuh |
| **Jawaban Survey Lapangan** | `survey_answers` | 72,331 | 100% Utuh |
| **Field Kuisioner Survey** | `survey_fields` | 58 | 100% Utuh |
| **Bagian Kuisioner Survey** | `survey_sections` | 6 | 100% Utuh |
| **Deteksi Anomali Jawaban** | `survey_answer_anomalies` | 3,588 | 100% Utuh |
| **Blok Peta Spasial** | `map_blocks` | 1,933 | 100% Utuh |
| **Batas Administrasi Kelurahan** | `kelurahan_boundaries` | 83 | 100% Utuh (83 Kelurahan Pekanbaru) |
| **Kecamatan Pekanbaru** | `kecamatan` | 15 (Pekanbaru) / 6,709 (Nasional) | 100% Utuh |
| **Kelurahan Pekanbaru** | `kelurahan` | 83 (Pekanbaru) / 83,282 (Nasional) | 100% Utuh |
| **Provinsi** | `provinsi` | 38 | 100% Tersedia |
| **Kabupaten / Kota** | `kabupaten` | 514 | 100% Utuh |
| **Integrasi Data OPD** | `integrasi_data_opd` | 9,264 | 100% Utuh |
| **Index Pencarian Integrasi OPD**| `integrasi_opd_search_index`| 27,669 | 100% Utuh |
| **Media & Berkas Unggahan** | `media` | 151,044 | 100% Utuh |
| **Log Audit Lanjutan** | `advanced_audit_logs` | 108,528 | 100% Utuh |
| **Token Akses API Personal** | `personal_access_tokens` | 2,829 | 100% Utuh |

---

## 6. Penanganan Penyesuaian Relasi & Integritas Referensial

- Selama proses impor, tabel `provinsi` diisi dengan data master wilayah (38 provinsi) dari referensi seeder asli (`wilayah_data.sql`) sehingga Foreign Key constraint `kabupaten_provinsi_id_foreign` berhasil terpasang secara sempurna (`ALTER TABLE` sukses).
- Seluruh 15 Kecamatan dan 83 Kelurahan Kota Pekanbaru terhubung 100% tanpa adanya data hilang, selaras dengan 83 poligon pada tabel `kelurahan_boundaries`.
