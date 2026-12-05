# 02. Database Audit — SIDAK / Surveyor Pekanbaru

> **Metode Audit:** Inspeksi langsung skema PostgreSQL (`pgsql`), `information_schema`, `pg_indexes`, `pg_stat_user_tables`, `pg_matviews`, dan query `SELECT` agregat read-only pada data aktual. Tidak ada data pribadi (NIK, No KK, nama, nomor HP) yang dicantumkan dalam dokumen ini.

---

## 1. Fakta Lingkungan Database

- **Engine:** PostgreSQL dengan ekstensi **PostGIS** (`geography(Point, 4326)`, `geometry(Polygon, 4326)`, `geometry(MultiPolygon, 4326)`).
- **Koneksi Aktif:** `pgsql` (default).
- **Formulir Aktif:** 1 formulir pada tabel `forms` → `id = 1`, `name = "Pendataan Terpadu Masyarakat Pekanbaru"`, `slug = "data-warga-pku"`, `is_active = true`.
- **Views & Materialized Views Terkait:**
  - **Compatibility Views (6):** `surveys`, `survey_sections`, `survey_fields`, `survey_answers` (memiliki trigger `INSTEAD OF UPDATE` `trg_survey_answers_upd`), `survey_has_blocks`, `survey_answer_anomalies`.
  - **Materialized Views (5):** `mv_dashboard_data_warga_pku_facts_answer`, `mv_dashboard_data_warga_pku_facts_warga`, `mv_dashboard_data_warga_pku_wilayah`, `mv_map_blocks_viewport`, `mv_survey_wilayah`.

---

## 2. Inventaris & Audit Tabel Domain Kependudukan, Survei, Spasial, dan OPD

| Tabel | Fungsi Saat Ini | Estimasi / Jumlah Record | PK | Unique Constraint | Foreign Key Utama | Soft Delete | Status Evaluasi |
|---|---|---:|---|---|---|---|---|
| `forms` | Master definisi formulir | 1 | `id` | `slug` | - | Tidak | Pertahankan |
| `form_sections` | Seksi formulir dinamis | 6 | `id` | - | `form_id → forms` | Tidak | Pertahankan |
| `form_fields` | Field formulir dinamis | 58 | `id` | - | `form_section_id`, `parent_field_id` | Tidak | Pertahankan |
| `form_answers` | Penyimpanan raw JSONB hasil survei | 72.331 (71.424 aktif, 907 deleted) | `id` | - | `form_id → forms`, `created_by → users` | Ya | Pertahankan (Immutable Raw) |
| `form_answer_locations` | Ekstraksi lokasi & koordinat PostGIS per survei | 72.331 | `id` | `form_answer_id` | `form_answer_id`, `form_id`, `kecamatan_id`, `kelurahan_id` | Tidak | Pertahankan + tambah `building_id` |
| `form_answer_blocks` | Relasi N:M survei ↔ blok peta | 2.070 | `id` | `(form_answer_id, map_block_id)` | `form_answer_id`, `form_id`, `map_block_id` | Tidak | Pertahankan |
| `form_answer_anomalies` | Catatan anomali data survei | 3.588 | `id` | - | `form_answer_id`, `form_id`, `anomaly_rule_id`, `kelurahan_id`, `detected_kelurahan_id`, `ignored_by` | Tidak | Pertahankan |
| `form_answer_workflow_states` | Status verifikasi terkini per survei | 72.331 | `id` | `form_answer_id` | `form_answer_id`, `form_id`, `current_status_id`, `last_actor_id` | Tidak | Pertahankan |
| `form_answer_workflow_histories` | Riwayat transisi verifikasi | 219.121 | `id` | - | `form_answer_id`, `form_id`, `from_status_id`, `to_status_id`, `actor_id` | Tidak | Pertahankan |
| `kks` | Master Nomor Kartu Keluarga | 53.058 | `id` | `no_kk` | - | Tidak | Kembangkan (+`head_of_household_person_id`, `deleted_at`, dll.) |
| `kk_anggotas` | Flat table anggota keluarga + identitas + alamat + profil | 174.309 (173.205 aktif, 1.104 deleted) | `id` | **TIDAK ADA** | `form_answer_id → form_answers`, `kk_id → kks`, `created_by → users` | Ya | Kembangkan (+`person_id`, temporal) & hapus `survey_answer_id` |
| `temporary_niks` | Pool NIK sementara (prefix `00`) | 357 | `id` | `nik` | `used_by → users` | Tidak | Pertahankan |
| `building_owners` | Master pemilik bangunan (tidak terisi) | **0** | `id` | **TIDAK ADA** (hanya index `nik`) | - | Tidak | Gantikan dengan `persons` + `building_ownerships` |
| `building_owner_records` | Riwayat kepemilikan bangunan (tidak terisi) | **0** | `id` | - | `building_owner_id → building_owners`, `form_answer_id → form_answers` | Tidak | Gantikan dengan `building_ownerships` |
| `map_blocks` | Poligon blok peta PostGIS (`Polygon, 4326`) | 1.933 | `id` | `unique_hash` | - (`kelurahan_id` tanpa FK formal) | Tidak | Pertahankan |
| `kelurahan_boundaries` | Poligon batas kelurahan (`MultiPolygon, 4326`) | 83 | `id` | - | - | Tidak | Pertahankan |
| `provinsi` / `kabupaten` / `kecamatan` / `kelurahan` | Master wilayah administratif | 38 / 514 / 6.709 / 83.282 | `id` | - | Hierarki FK wilayah | Tidak | Pertahankan |
| `regional_rws` & `regional_rw_assignments` | Target tagging per RW & penugasan surveyor | 0 / 0 | `id` | `(kelurahan_id, rw)` | `kecamatan_id`, `kelurahan_id`, `user_id` | Tidak | Pertahankan |
| `opd_data_sources` | Master konfigurasi sumber data OPD | 2 (`bapenda-nop`, `dinkes-kesehatan`) | `id` | `code` | - | Tidak | Pertahankan |
| `integrasi_data_opd` | Hasil pencocokan NIK terhadap API/Excel OPD (kondisi terakhir) | 9.264 | `id` | `(nik, opd_id)` | `opd_id → opd_data_sources` | Tidak | Pertahankan sebagai compatibility layer; gantikan inti penyimpanan ke `opd_dataset_records` & `opd_dataset_record_histories` |
| `integrasi_opd_search_index` | Indeks facet datar untuk filter peta GIS | 27.669 | `id` | `(survey_answer_id, nik, opd_id, filter_key, filter_value)` | `form_answer_id → form_answers`, `opd_id → opd_data_sources` | Tidak | Kembangkan (ganti `survey_answer_id` → `form_answer_id`, +`person_id`) |
| `opd_sync_runs` | Log eksekusi batch sinkronisasi OPD | 0 | `id` | - | `opd_id`, `initiated_by` | Tidak | Pertahankan |
| `opd_callback_events` | Log webhook/callback dari OPD | 0 | `id` | `(opd_id, event_id)` | `opd_id` | Tidak | Pertahankan |
| `kependudukan_verification_logs` | Log verifikasi kependudukan | 0 | `id` | - | `form_answer_id`, `user_id` | Tidak | Pertahankan |
| `kependudukan_block_logs` | Log operasi blok peta | 0 | `id` | - | `user_id` | Tidak | Pertahankan |
| `media` | Spatie MediaLibrary (foto bangunan & responden) | 151.044 | `id` | - | Polimorfik (`model_type`, `model_id`) | Ya | Pertahankan |

---

## 3. Audit Redundansi `survey_answer_id` vs `form_answer_id`

Investigasi dilakukan pada **seluruh 3 tabel** yang memiliki pasangan kolom `form_answer_id` dan `survey_answer_id`:

### 3.1 Tabel `kk_anggotas` (174.309 total baris)

| Metrik | Jumlah Baris | Persentase | Keterangan |
|---|---:|---:|---|
| Total baris (termasuk soft-deleted) | 174.309 | 100,00% | `173.205` aktif, `1.104` soft-deleted |
| `form_answer_id = survey_answer_id` (keduanya NOT NULL) | 174.233 | 99,96% | **100% identik** |
| `form_answer_id != survey_answer_id` | **0** | 0,00% | Tidak ada konflik nilai |
| Hanya `form_answer_id` terisi (`survey_answer_id` NULL) | **0** | 0,00% | - |
| Hanya `survey_answer_id` terisi (`form_answer_id` NULL) | **0** | 0,00% | - |
| Keduanya NULL (`form_answer_id IS NULL AND survey_answer_id IS NULL`) | **76** | 0,04% | `17` aktif + `59` soft-deleted (akibat orphan cleanup di `SyncKKFromSurveyAnswer.php`) |
| Referensi yatim (`form_answer_id` tidak ada di `form_answers`) | **0** | 0,00% | Integritas referensial terjaga |

**Constraint & Index terkait pada `kk_anggotas`:**
- Foreign Key: `kk_anggotas_form_answer_id_foreign` (`form_answer_id → form_answers.id`). Tidak ada FK pada `survey_answer_id`.
- Index: `idx_kk_anggotas_form_answer_id` (partial index `WHERE deleted_at IS NULL`) dan `kk_anggotas_survey_answer_id_index` (redundant B-tree index).

### 3.2 Tabel `integrasi_opd_search_index` (27.669 total baris)
- `both_equal`: **27.669** (100%), `mismatch_or_null`: **0**.
- **Peringatan Penting:** Unique constraint `uq_opd_search_entry (survey_answer_id, nik, opd_id, filter_key, filter_value)` dan composite index `idx_opd_search_lookup (opd_code, filter_key, filter_value, survey_answer_id)` masih bergantung langsung pada kolom `survey_answer_id`! Wajib di-recreate menggunakan `form_answer_id` sebelum kolom `survey_answer_id` dihapus.

### 3.3 Tabel `building_owner_records` (0 total baris)
- Total baris: **0**. Memiliki FK pada `form_answer_id` dan index redundant `building_owner_records_survey_answer_id_index`.

---

## 4. Audit Kualitas Data Aktual (`kk_anggotas`, `kks`, `integrasi_data_opd`)

### 4.1 Kualitas Data `kk_anggotas` (173.205 baris aktif)

| Indikator Kualitas | Jumlah | Temuan & Implikasi Desain |
|---|---:|---|
| Total baris aktif (`deleted_at IS NULL`) | 173.205 | - |
| NIK unik (non-empty) | 173.188 | Selisih 17 baris berasal dari 17 NIK duplikat |
| NIK kosong / NULL | 0 | Tidak ada NIK kosong pada data aktif |
| NIK duplikat (muncul > 1x aktif) | **17 NIK** (34 baris, maks 2x/NIK) | Semua berada di KK & `form_answer_id` yang sama (`niks_in_multiple_kks = 0`, `niks_in_multiple_form_answers = 0`) → duplikasi intra-survei akibat tidak adanya unique constraint |
| `is_nik_temporary = true` | 4.279 | 1 baris berflag temporary tetapi tidak berawalan `00` (`prefix_00_nik = 4.278`, kemungkinan karena panjang != 16) |
| Panjang NIK != 16 digit | 1 | Perlu validasi & penandaan status `invalid_format` saat backfill |
| NIK mengandung karakter non-numerik | 0 | Bersih secara karakter |
| Format `tgl_lahir` = `DD-MM-YYYY` | 148.612 | 85,80% |
| Format `tgl_lahir` = `YYYY-MM-DD` | 24.586 | 14,19% |
| Format `tgl_lahir` = lainnya (`other`) | **7** | Perlu parser multi-format + kolom `birth_date_raw` agar backfill tidak gagal |
| `status_warga_pekanbaru = true` | 160.077 | 92,42% warga Pekanbaru |
| `status_kematian = true` | 0 | Belum dimanfaatkan aktif |

### 4.2 Kualitas Data `kks` (53.058 baris)
- `distinct_no_kk`: 53.058 (100% unik berkat `kks_no_kk_unique`).
- `empty_no_kk`: 0.
- `non_16_no_kk`: **62** KK memiliki panjang `no_kk != 16` (termasuk kemungkinan `TEMP-KK-*` atau `RECOVER-KK-*` atau salah ketik).
- `kks_without_active_members`: **284** KK tidak memiliki anggota aktif (`deleted_at IS NULL`).

### 4.3 Distribusi Kardinalitas Bangunan ↔ KK (`form_answers` aktif = 71.424)
- `0_kk` (bangunan non-hunian / kosong / tidak ada KK): **19.897** (27,86%)
- `1_kk`: **44.645** (62,51%)
- `2_kk`: **3.301** (4,62%)
- `3_plus_kk`: **3.581** (5,01%)
- **Total bangunan multi-KK:** **6.882 bangunan** (9,64%) → membuktikan secara empiris relasi `1 Bangunan : N Kartu Keluarga`.
- Konsistensi ekstensi `form_answers` (71.424 aktif): `has_location = 71.424` (100%), `has_workflow = 71.424` (100%), `has_block = 1.951` (2,73%), `has_kk_anggota = 48.510` (67,92%).

### 4.4 Kualitas Data `integrasi_data_opd` (9.264 baris)

| `opd_id` | Kode OPD | Tipe | Status | `sync_source` | Total Baris | Cocok di `kk_anggotas` |
|---:|---|---|---|---|---:|---:|
| 1 | `bapenda-nop` | API (Bearer) | `EXIST` | `SCHEDULE` | 9.223 | 9.223 |
| 1 | `bapenda-nop` | API (Bearer) | `NOT_EXIST` | `SCHEDULE` | 1 | 0 |
| 4 | `dinkes-kesehatan` | EXCEL | `NOT_EXIST` | `EXCEL_IMPORT` | 40 | 0 |

- **Temuan Kritis 1 (NIK OPD Terapung):** Terdapat **41 NIK** yang ada di data OPD (`1` Bapenda, `40` Dinkes) tetapi belum tercatat di `kk_anggotas`. Dalam arsitektur Population Data Hub, NIK dari OPD tetap harus dapat diregistrasikan atau dilacak melalui `opd_person_matches` (status `unmatched`) hingga tertaut ke `persons`.
- **Temuan Kritis 2 (Konflasi OPD + Dataset + Channel pada `opd_data_sources`):** Tabel `opd_data_sources` saat ini mencampur identitas instansi OPD, dataset, dan metode integrasi (`API`/`EXCEL`) dalam satu tabel. Terbukti pada `TableImportOpdExcel::saveNewOpd()` yang membuat baris `opd_data_sources` baru dengan dummy `endpoint_url` untuk setiap import Excel, serta `OpdDynamicImportService::buildPreview()` yang mewajibkan kolom NIK (`throw InvalidArgumentException`) dan hanya membaca 1 active sheet.
- **Temuan Kritis 3 (Kunci `UNIQUE (nik, opd_id)` pada `integrasi_data_opd`):** Membatasi 1 NIK hanya bisa memiliki 1 record per OPD — tidak mendukung multi-dataset per OPD, tidak mendukung multi-record per NIK dalam satu dataset, dan tidak mendukung dataset tanpa atribut NIK.

---

## 5. Audit Struktur JSON Aktual `form_answers.answers` (`form_id = 1`, 71.424 Record Aktif)

### 5.1 Top-Level Keys
| Key | Jumlah Record | Persentase | Catatan |
|---|---:|---:|---|
| `informasi_alamat` | 71.424 | 100,00% | Selalu ada |
| `informasi_bangunan` | 71.424 | 100,00% | Selalu ada |
| `verifikasi_data_pbb` | 71.424 | 100,00% | Selalu ada |
| `verifikasi_data_pdam` | 71.424 | 100,00% | Selalu ada |
| `verifikasi_surveyor` | 71.424 | 100,00% | Selalu ada |
| `pendataan_kartu_keluarga` | 68.437 | 95,82% | Tidak ada pada 2.987 record |

> **Fakta Penting:** Key `status_keberadaan_kepala_keluarga` **TIDAK** berada di root JSON, melainkan berada di dalam setiap elemen array `pendataan_kartu_keluarga[*]` (ditemukan pada `53.314` dari `53.341` elemen KK).

### 5.2 Sub-Keys per Section & Tingkat Keterisian (Non-Empty)

| Section | Sub-Key | Muncul di Record | Terisi (Non-Empty) | % Terisi |
|---|---|---:|---:|---:|
| `informasi_alamat` | `alamat_lengkap`, `kecamatan`, `kelurahan`, `koordinat`, `rt`, `rw` | 71.424 | 71.424 | 100,0% |
| `informasi_alamat` | `jumlah_keluarga`, `jumlah_penghuni` | 71.424 | 58.970 | 82,6% |
| `informasi_alamat` | `keterangan_alamat` | 71.424 | 47.769 | 66,9% |
| `informasi_bangunan` | `imb_pbg`, `jenis_bangunan`, `sub_jenis_bangunan`, `status_hunian`, `status_kepemilikan_bangunan`, `status_kepemilikan_tanah` | 71.424 | 71.424 | 100,0% |
| `informasi_bangunan` | `daya_listrik` | 71.424 | 71.169 | 99,6% |
| `informasi_bangunan` | `luasan_bangunan` | 71.424 | 60.541 | 84,8% |
| `informasi_bangunan` | `luasan_tanah` | 71.424 | 60.447 | 84,6% |
| `informasi_bangunan` | `kelayakan_bangunan` | 71.424 | 55.264 | 77,4% |
| `informasi_bangunan` | `nama_kepemilikan_bangunan` | 68.377 | 30.465 | 42,7% |
| `informasi_bangunan` | `nik_kepemilikan_bangunan` | 68.377 | 24.878 | 34,8% |
| `verifikasi_data_pbb` | `nama_wp` | 71.424 | 6.835 | 9,6% |
| `verifikasi_data_pbb` | `nop` | 71.424 | 4.914 | 6,9% |
| `verifikasi_data_pbb` | `keterangan_nop` | 71.424 | 547 | 0,8% |
| `verifikasi_data_pdam` | `nama_pemilik_sambungan` | 71.424 | 1.249 | 1,7% |
| `verifikasi_data_pdam` | `nomor_pelanggan_pdam` | 71.424 | 135 | 0,2% |
| `verifikasi_surveyor` | `nama_responden` | 71.424 | 71.424 | 100,0% |
| `verifikasi_surveyor` | `foto_bangunan_tampak_depan` | 71.423 | 71.423 | 100,0% |
| `verifikasi_surveyor` | `foto_bersama_responden` | 71.422 | 71.422 | 100,0% |
| `verifikasi_surveyor` | `keluhan_warga` | 71.412 | 40.237 | 56,3% |

### 5.3 Sub-Keys `pendataan_kartu_keluarga[*]` (53.341 Elemen KK) & `anggota_keluarga[*]` (173.188 Elemen Anggota)

- **Level KK:** `no_kk` (53.341/53.341), `anggota_keluarga` (53.341, non-empty 53.307), `status_keberadaan_kepala_keluarga` (53.314/53.314).
- **Level Anggota:**
  - Wajib terisi (100%): `nik`, `nama`, `jk`, `tgl_lahir`, `agama`, `status_hubungan`, `status_warga_pku`.
  - Opsional tinggi: `pendidikan_terakhir` (87,5%), `status_bekerja` (84,7%), `jurusan_terakhir` (31,9%).
  - Opsional rendah (sparse): `jenis_pekerjaan` (5,3%), `no_hp` (4,7%), `pengalaman_kerja` (0,24% / 414 orang → 466 item), `riwayat_pelatihan` (0,05% / 79 orang → 82 item), `riwayat_sertifikasi` (0,04% / 71 orang → 76 item).
- **Variasi Schema Array Nested (Temuan Kritis):**
  - `pengalaman_kerja[*]`: konsisten `jabatan`, `nama_perusahaan`, `tahun_mulai`, `tahun_selesai` (466 item).
  - `riwayat_pelatihan[*]`: konsisten `nama_pelatihan`, `penyelenggara`, `tahun` (82 item).
  - `riwayat_sertifikasi[*]`: **INKONSISTEN**! Ditemukan 2 versi schema pada data aktual: `penerbit` (44) vs `lembaga_penerbit` (32), dan `tahun` (44) vs `tahun_terbit` (32), selain `nama_sertifikasi` (76). Parser normalisasi wajib mendukung fallback kedua pasangan key tersebut!
  - `kk_anggotas.riwayat_menetap[*]`: `pesan`, `diupdate_oleh`, `tanggal` (173.308 item), `koordinat` (173.291 item).

---

## 6. Ringkasan Temuan Masalah Database

1. Tidak ada tabel master penduduk (`persons`) sehingga NIK tidak menjadi entitas sentral dan 41 NIK OPD menjadi "terapung".
2. Redundansi kolom `survey_answer_id` di 3 tabel + ketergantungan constraint/index di `integrasi_opd_search_index`.
3. `kk_anggotas` tidak memiliki unique constraint terhadap duplikasi intra-survei (17 NIK duplikat) dan menyimpan `tgl_lahir` sebagai `VARCHAR` multi-format serta wilayah sebagai teks mentah.
4. `building_owners` & `building_owner_records` kosong (0 baris) karena bug mapping path JSON, dan belum ada tabel entitas `buildings`.
5. Tidak ada tabel histori untuk perubahan data OPD (`integrasi_data_opd` overwrite-in-place) maupun tabel konflik data antar-sumber.
6. Tidak ada tabel kontrol sinkronisasi (`survey_sync_logs`) untuk menjamin idempotensi dan pelacakan error sinkronisasi.
