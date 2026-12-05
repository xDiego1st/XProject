# Current Database & Environment Audit

## 1. Spesifikasi Lingkungan
- **Framework**: Laravel 13.39.0
- **PHP**: 8.5.0
- **Database Engine**: PostgreSQL 18.1 (Homebrew on aarch64-apple-darwin24.6.0)
- **Spatial Extension**: PostGIS 3.6.1 (GEOS 3.14.1, PROJ 9.7.1)
- **Database Target**: `db_sidak` (Kondisi awal: Kosong/fresh setelah `migrate:fresh`)
- **Database Staging (Sumber Data)**: `db_sidak_staging` (101 tabel publik, hasil restore dari dump)
- **File Backup Dump**: `backup_db_surveyor.dump` (Ukuran: 292,153,227 bytes, Format: PostgreSQL custom database dump v1.15-0, SHA-256: `f4940694d19c8d861094018a067743c5870e9627ab6e886f4579cbf95a10d3bc`)

## 2. Inventaris Tabel & Data Kritis pada `db_sidak_staging`

| Nama Tabel Lama | Jumlah Baris | Kategori | Catatan Integritas |
|---|---|---|---|
| `surveys` | 1 | Survey Master | Berisi slug `data-warga-pku` |
| `survey_sections` | 6 | Survey Structure | Definisi section kuesioner |
| `survey_fields` | 58 | Survey Structure | Definisi field pertanyaan |
| `survey_answers` | 72,331 | Survey Answers | Data transaksi pengisian kuesioner |
| `survey_has_blocks` | 2,070 | Spatial Relation | Relasi jawaban dengan blok poligon |
| `survey_answer_anomalies` | 3,588 | Anomaly Engine | Rekaman anomali batas wilayah |
| `survey_answer_changes` | 0 | Legacy Log | Tidak memiliki data (0 baris), dapat dihapus total |
| `users` | 440 | IAM | Akun admin, surveyor, kelurahan, kecamatan. Password hash wajib dipertahankan |
| `roles` | 8 | IAM (Spatie) | SUPER-ADMIN, ADMIN, VALIDATOR, SURVEYOR, USER, dll. |
| `permissions` | 17 | IAM (Spatie) | Master permissions |
| `model_has_roles` | 440 | IAM (Spatie) | Relasi user ke role |
| `role_has_permissions` | 76 | IAM (Spatie) | Hak akses per role |
| `kks` | 53,058 | Kependudukan | Data Kartu Keluarga |
| `kk_anggotas` | 174,309 | Kependudukan | Data Anggota Keluarga (relasi ke survey_answer_id) |
| `map_blocks` | 1,933 | GIS / Spasial | Data polygon blok persil (geom MultiPolygon) |
| `kelurahan_boundaries` | 83 | GIS / Spasial | Batas wilayah kelurahan Kota Pekanbaru |
| `provinsi` | 38 | Master Wilayah | Master provinsi se-Indonesia |
| `kabupaten` | 514 | Master Wilayah | Master kabupaten/kota se-Indonesia |
| `kecamatan` | 6,709 | Master Wilayah | Master kecamatan se-Indonesia |
| `kelurahan` | 83,282 | Master Wilayah | Master kelurahan se-Indonesia |
| `media` | 151,044 | Spatie Media | Media foto lampiran (model_type: `App\Models\SurveyAnswer`) |
| `advanced_audit_logs` | 108,528 | Audit Trail | Log audit (auditable_type: `App\Models\SurveyAnswer`) |
| `integrasi_data_opd` | 9,264 | Integrasi OPD | Data rekonsiliasi NIK dari OPD Pekanbaru |
| `integrasi_opd_search_index` | 27,669 | Integrasi OPD | Indeks pencarian data OPD (relasi ke survey_answer_id) |
| `opd_data_sources` | 2 | Integrasi OPD | Konfigurasi sumber API OPD |
| `temporary_niks` | 357 | Kependudukan | Catatan NIK sementara hasil generator |
| `building_owners` | 0 | Kepemilikan Aset | Struktur siap pakai |
| `building_owner_records` | 0 | Kepemilikan Aset | Struktur siap pakai |
| `web_settings` | 23 | Konfigurasi Web | Konfigurasi identitas sistem SIDAK |

## 3. Karakteristik Status & Koordinat pada `survey_answers` (Staging)
- **Total Baris**: 72,331
- **Memiliki Koordinat (`koordinat` text)**: 72,327
- **Memiliki PostGIS Point (`point_koordinat` geography)**: 72,327
- **Memiliki Relasi Kelurahan (`kelurahan_id`)**: 72,328
- **Distribusi Workflow**:
  - `status_survey = 1` (Diajukan): Normal = 12,566; Ditolak (`status_penolakan = true`) = 2,332
  - `status_survey = 2` (Verifikasi Kelurahan): Normal = 14,994; Ditolak (`status_penolakan = true`) = 1,351
  - `status_survey = 3` (Verifikasi Kecamatan / Selesai): Normal = 40,971; Ditolak (`status_penolakan = true`) = 117
- **Audit Trail Workflow pada kolom `logs`**:
  - Kolom `logs` pada `survey_answers` berisi array JSON tindakan audit seperti:
    - `action: "create"`
    - `action: "kelurahan_verified"`
    - `action: "kecamatan_approved"`
    - `action: "kelurahan_rejected"`
    - `action: "super_admin_rejected"`
    - `action: "status_reset"`
  - Riwayat ini menjadi sumber data untuk mengisi tabel `form_answer_workflow_histories`.
