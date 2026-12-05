# 08. Data Mapping — `form_answers.answers` & OPD Payloads ke Skema Target

> **Sumber Kebenaran:** Pemetaan ini disusun berdasarkan **seluruh key aktual** yang terdeteksi dari audit 71.424 record aktif `form_answers` (`form_id = 1`) dan 9.264 record `integrasi_data_opd`.

---

## 1. Mapping Section `informasi_alamat` (100% muncul di 71.424 record)

| JSON Path | Tabel Tujuan | Kolom Tujuan | Transformasi | Nullable | Keterangan |
|---|---|---|---|---:|---|
| `informasi_alamat.kecamatan` | `buildings`, `form_answer_locations` | `kecamatan_id` | Lookup ke `kecamatan.id` (via `kelurahan.kecamatan_id` agar akurat) | YES | Menghindari inkonsistensi ejaan teks |
| `informasi_alamat.kelurahan` | `buildings`, `form_answer_locations` | `kelurahan_id` | Lookup ke `kelurahan.id` (Kota Pekanbaru) | YES | Tetap simpan teks di `person_domicile_histories.address_snapshot` |
| `informasi_alamat.rw` | `buildings`, `form_answer_locations`, `kk_anggotas` | `rw` | Trim & zero-pad 3 digit opsional (`str_pad` jika konsisten; simpan trimmed) | YES | Sinkron juga ke `regional_rws` jika cocok |
| `informasi_alamat.rt` | `buildings`, `form_answer_locations`, `kk_anggotas` | `rt` | Trim whitespace | YES | - |
| `informasi_alamat.alamat_lengkap` | `buildings`, `form_answer_locations`, `person_domicile_histories` | `full_address` / `alamat` / `address_snapshot` | Normalisasi spasi berlebih (`cleanSpaces`) | YES | - |
| `informasi_alamat.keterangan_alamat` | `buildings` | `address_notes` | Trim; string kosong `""` → `NULL` | YES | Terisi di 66,9% record |
| `informasi_alamat.koordinat` | `buildings`, `form_answer_locations` | `koordinat`, `latitude`, `longitude`, `point_koordinat` | Split `"lat, lng"` → `NUMERIC(10,8)` & `NUMERIC(11,8)` → `ST_SetSRID(ST_MakePoint(lng, lat), 4326)::geography` | YES | Validasi range lat/lng Pekanbaru |
| `informasi_alamat.jumlah_keluarga` | `buildings` | `family_count` | Cast integer; verifikasi ulang terhadap `COUNT(DISTINCT kk_id)` aktif | NO (default 0) | Terisi di 82,6% record |
| `informasi_alamat.jumlah_penghuni` | `buildings` | `occupant_count` | Cast integer; verifikasi ulang terhadap `COUNT(person_id)` aktif | NO (default 0) | Terisi di 82,6% record |

---

## 2. Mapping Section `informasi_bangunan` (100% muncul di 71.424 record)

| JSON Path | Tabel Tujuan | Kolom Tujuan | Transformasi | Nullable | Keterangan |
|---|---|---|---|---:|---|
| `informasi_bangunan.jenis_bangunan` | `buildings` | `building_type` | Trim & standardisasi kapitalisasi | YES | Contoh: `Hunian`, `Non Hunian` |
| `informasi_bangunan.sub_jenis_bangunan` | `buildings` | `building_sub_type` | Trim | YES | Contoh: `Rumah Tinggal`, `Ruko` |
| `informasi_bangunan.status_hunian` | `buildings` | `occupancy_status` | Trim | YES | Contoh: `Dihuni`, `Tidak Dihuni` |
| `informasi_bangunan.kelayakan_bangunan` | `buildings` | `habitability_status` | Trim; kosong → `NULL` | YES | Terisi di 77,4% record |
| `informasi_bangunan.luasan_tanah` | `buildings` | `land_area_m2` | Strip karakter non-numerik (koma → titik), cast `NUMERIC(12,2)`; invalid → `NULL` | YES | Terisi di 84,6% record |
| `informasi_bangunan.luasan_bangunan` | `buildings` | `building_area_m2` | Strip karakter non-numerik, cast `NUMERIC(12,2)`; invalid → `NULL` | YES | Terisi di 84,8% record |
| `informasi_bangunan.daya_listrik` | `buildings` | `electricity_va` | Trim (ikuti normalisasi `NormalizeDayaListrik`) | YES | Terisi di 99,6% record |
| `informasi_bangunan.imb_pbg` | `buildings` | `imb_pbg_status` | Trim | YES | Contoh: `Ada`, `Tidak Ada` |
| `informasi_bangunan.status_kepemilikan_tanah` | `buildings` | `land_ownership_status` | Trim | YES | Contoh: `SHM`, `SKGR` |
| `informasi_bangunan.status_kepemilikan_bangunan` | `buildings`, `building_ownerships` | `building_ownership_status` / `ownership_status` | Trim | YES | Contoh: `Milik Sendiri`, `Kontrak/Sewa` |
| `informasi_bangunan.nik_kepemilikan_bangunan` | `building_ownerships` (+ link `persons`) | `owner_nik`, `person_id` | Trim & digit-only; jika cocok di `persons.primary_nik` isi `person_id` | YES | Terisi di 24.878 record (34,8%); memperbaiki bug root-path lama! |
| `informasi_bangunan.nama_kepemilikan_bangunan` | `building_ownerships` | `owner_name` | Trim; hanya buat baris `building_ownerships` jika `owner_nik` atau `owner_name` terisi | YES | Terisi di 30.465 record (42,7%) |

---

## 3. Mapping Section `verifikasi_data_pbb` & `verifikasi_data_pdam` (Hasil Survei Lapangan)

| JSON Path | Tabel Tujuan | Kolom Tujuan | Transformasi | Nullable | Keterangan |
|---|---|---|---|---:|---|
| `verifikasi_data_pbb.nop` | `buildings` | `survey_pbb_nop` | Trim & strip spasi berlebih | YES | Terisi di 4.914 record (6,9%); data PBB resmi dari API Bapenda dikelola terpisah pada `opd_dataset_records` |
| `verifikasi_data_pbb.nama_wp` | `buildings` | `survey_pbb_taxpayer_name` | Trim | YES | Terisi di 6.835 record (9,6%) |
| `verifikasi_data_pbb.keterangan_nop` | `buildings` | `survey_pbb_notes` | Trim | YES | Terisi di 547 record (0,8%) |
| `verifikasi_data_pdam.nomor_pelanggan_pdam` | `buildings` | `survey_pdam_customer_no` | Trim | YES | Terisi di 135 record (0,2%); data pelanggan resmi PDAM dikelola terpisah pada `opd_dataset_records` |
| `verifikasi_data_pdam.nama_pemilik_sambungan` | `buildings` | `survey_pdam_owner_name` | Trim | YES | Terisi di 1.249 record (1,7%) |

---

## 4. Mapping Section `verifikasi_surveyor`

| JSON Path | Tabel Tujuan | Kolom Tujuan | Transformasi | Nullable | Keterangan |
|---|---|---|---|---:|---|
| `verifikasi_surveyor.nama_responden` | `form_answers` (tetap di JSONB) | `answers->'verifikasi_surveyor'->>'nama_responden'` | Tetap pada raw survei (metadata event survei, bukan entitas penduduk terpisah) | NO | 100% terisi |
| `verifikasi_surveyor.keluhan_warga` | `form_answers` (tetap di JSONB) | `answers->'verifikasi_surveyor'->>'keluhan_warga'` | Tetap pada raw survei (atribut event survei) | YES | Terisi di 56,3% record |
| `verifikasi_surveyor.foto_bangunan_tampak_depan` | `media` (Spatie) + `form_answers` | `media` (`collection_name = 'survey_uploads'`, `custom_properties.field`) | Sudah dikelola Spatie MediaLibrary (`151.044` baris) | YES | Jangan diduplikasi ke tabel lain |
| `verifikasi_surveyor.foto_bersama_responden` | `media` (Spatie) + `form_answers` | `media` (`collection_name = 'survey_uploads'`, `custom_properties.field`) | Sudah dikelola Spatie MediaLibrary | YES | Jangan diduplikasi ke tabel lain |

---

## 5. Mapping Section `pendataan_kartu_keluarga[*]` & `anggota_keluarga[*]`

### 5.1 Level Kartu Keluarga (`pendataan_kartu_keluarga[*]`)

| JSON Path | Tabel Tujuan | Kolom Tujuan | Transformasi | Nullable | Keterangan |
|---|---|---|---|---:|---|
| `pendataan_kartu_keluarga[*].no_kk` | `kks` | `no_kk`, `is_kk_temporary` | Trim; `is_kk_temporary = true` jika `strlen != 16` atau prefix `00` / `TEMP-KK-` / `RECOVER-KK-` | NO | 53.341 elemen KK |
| `pendataan_kartu_keluarga[*].status_keberadaan_kepala_keluarga` | `kks` | `head_presence_status` | Trim (contoh: `Iya`, `Tidak`) | YES | **Fakta Audit:** berada di dalam elemen KK (53.314/53.341), bukan di root! |

### 5.2 Level Anggota Keluarga (`pendataan_kartu_keluarga[*].anggota_keluarga[*]`)

| JSON Path | Tabel Tujuan | Kolom Tujuan | Transformasi | Nullable | Keterangan |
|---|---|---|---|---:|---|
| `...anggota_keluarga[*].nik` | `persons`, `person_identifiers`, `kk_anggotas` | `primary_nik`, `is_nik_temporary`, `nik_verification_status` | Trim; `is_nik_temporary = str_starts_with(nik, '00') \|\| strlen(nik) !== 16`; jika `strlen != 16` set `invalid_format` | YES | 173.188 elemen; kunci rekonsiliasi utama `persons` |
| `...anggota_keluarga[*].nama` | `persons` (+ `kk_anggotas` transisi) | `full_name` | `cleanSpaces` | NO | 100% terisi |
| `...anggota_keluarga[*].jk` | `persons` | `gender` | Normalisasi ke `'L'` / `'P'` | YES | 100% terisi |
| `...anggota_keluarga[*].tgl_lahir` | `persons` | `birth_date`, `birth_date_raw` | Multi-format parser: `DD-MM-YYYY` (148.612) & `YYYY-MM-DD` (24.586) → `DATE`; jika gagal (7 kasus) set `birth_date = NULL` & simpan raw di `birth_date_raw` | YES | Menghilangkan risiko gagal backfill |
| `...anggota_keluarga[*].agama` | `persons` | `religion` | Trim | YES | 100% terisi |
| `...anggota_keluarga[*].status_warga_pku` | `persons` | `is_pekanbaru_resident` | `'Warga Pekanbaru'` / `true` / `1` → `true`; selain itu → `false` | YES | 100% terisi |
| `...anggota_keluarga[*].status_hubungan` | `kk_anggotas`, `kks` | `status_hubungan`; jika `'Kepala Keluarga'` → `kks.head_of_household_person_id` | Trim | YES | 100% terisi |
| `...anggota_keluarga[*].no_hp` | `person_contacts` | `contact_type = 'phone'`, `contact_value` | Trim & normalisasi nomor; hanya insert jika non-empty (skip `""`) | YES | Terisi di 8.062 elemen (4,7%) |
| `...anggota_keluarga[*].pendidikan_terakhir` | `person_educations` | `education_level` | Trim; hanya insert/update jika non-empty | YES | Terisi di 87,5% elemen |
| `...anggota_keluarga[*].jurusan_terakhir` | `person_educations` | `major` | Trim; `""` → `NULL` | YES | Terisi di 31,9% elemen |
| `...anggota_keluarga[*].status_bekerja` | `person_employments` | `record_kind = 'current_status'`, `employment_status`, `is_current = true` | Trim; hanya insert jika `status_bekerja` atau `jenis_pekerjaan` non-empty | YES | Terisi di 84,7% elemen |
| `...anggota_keluarga[*].jenis_pekerjaan` | `person_employments` | `occupation_type` | Trim; `""` → `NULL` | YES | Terisi di 5,3% elemen |
| `...anggota_keluarga[*].pengalaman_kerja[*]` | `person_employments` | `record_kind = 'work_experience'`, `company_name` (`nama_perusahaan`), `job_title` (`jabatan`), `start_year` (`tahun_mulai`), `end_year` (`tahun_selesai`) | Cast tahun ke `SMALLINT` (invalid → `NULL`); skip jika array kosong | YES | 466 item pada 414 orang |
| `...anggota_keluarga[*].riwayat_pelatihan[*]` | `person_credentials` | `credential_type = 'training'`, `title` (`nama_pelatihan`), `issuer` (`penyelenggara`), `issued_year` (`tahun`) | Cast tahun ke `SMALLINT`; skip jika array kosong | YES | 82 item pada 79 orang |
| `...anggota_keluarga[*].riwayat_sertifikasi[*]` | `person_credentials` | `credential_type = 'certification'`, `title` (`nama_sertifikasi`), `issuer` (`penerbit ?? lembaga_penerbit`), `issued_year` (`tahun ?? tahun_terbit`) | **Wajib fallback 2 versi key** sesuai temuan audit! | YES | 76 item pada 71 orang |

---

## 6. Mapping Payload OPD Eksisting & Masa Depan ke Dynamic Multi-Dataset Engine

Seluruh dataset OPD — baik yang sudah ada maupun yang akan didaftarkan administrator di masa depan — dipetakan secara dinamis melalui `opd_dataset_schemas` + `opd_dataset_fields` tanpa membuat tabel fisik khusus per OPD:

| Sumber OPD Eksisting (`opd_data_sources`) | Pemetaan ke Arsitektur Multi-Dataset | Penyimpanan Record & Histori | Canonical & NIK Matching |
|---|---|---|---|
| `bapenda-nop` (`opd_id = 1`, API, 9.224 baris: `success`, `message`, `meta`, `data`) | `opds.code = 'bapenda'` → `opd_datasets.code = 'bapenda_objek_pbb'` (`channel = 'api'`, `has_nik_attribute = true`) | `raw_payload` + `mapped_payload` di `opd_dataset_records`; versi perubahan di `opd_dataset_record_histories`; facet (`total_nop`, `has_tunggakan`, `pbb_status`) di `integrasi_opd_search_index` | `nik` → `canonical.nik` (tautkan ke `persons` via `opd_person_matches`); `nop` → `canonical.nop`; `nama_wp` tetap atribut spesifik dataset |
| `dinkes-kesehatan` (`opd_id = 4`, EXCEL, 40 baris: `attributes`, `imported_at`, `source_file`) | `opds.code = 'dinkes'` → `opd_datasets.code = 'dinkes_kesehatan'` (`channel = 'excel'`, `has_nik_attribute = true`) | `raw_payload` + `mapped_payload` di `opd_dataset_records`; histori batch di `opd_ingestion_batches` | `nik` → `canonical.nik`; 40 NIK `NOT_EXIST` tercatat `match_status = 'unmatched'` di `opd_person_matches` & otomatis tertaut saat disurvei |
| Dataset OPD Baru (API/Excel, dengan atau tanpa NIK) | Admin mendaftarkan via UI pada `opd_datasets` + `opd_dataset_connections` + `opd_dataset_schemas` + `opd_dataset_fields` | Masuk otomatis ke `opd_dataset_records` & `opd_dataset_record_histories` (**0 DDL baru, 0 perubahan kode**) | Jika `has_nik_attribute = false` → `match_status = 'not_applicable'`; jika `true` → diproses oleh NIK Matching Engine |
