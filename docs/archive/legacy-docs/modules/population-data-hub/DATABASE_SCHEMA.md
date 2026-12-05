# 06. Database Schema — Spesifikasi Tabel Target Population Data Hub

> **Konvensi:** PostgreSQL 15+ dengan PostGIS. Penamaan `snake_case` plural konsisten dengan standar Laravel/SIDAK saat ini. Seluruh NIK dan No KK disimpan sebagai `VARCHAR` (string), bukan integer.

---

## 1. Ringkasan Klasifikasi Tabel

- **Dipertahankan Tanpa Perubahan Struktural:** `forms`, `form_sections`, `form_fields`, `form_answers`, `form_answer_blocks`, `form_answer_anomalies`, `form_answer_workflow_states`, `form_answer_workflow_histories`, `form_statuses`, `form_status_transitions`, `map_blocks`, `kelurahan_boundaries`, `provinsi`, `kabupaten`, `kecamatan`, `kelurahan`, `regional_rws`, `regional_rw_assignments`, `temporary_niks`, `opd_data_sources`, `opd_sync_runs`, `opd_callback_events`, `media`.
- **Dikembangkan (Altered):** `form_answer_locations` (+`building_id`), `kks` (+kolom metadata & soft delete), `kk_anggotas` (+`person_id`, temporal columns, wilayah FK; **hapus `survey_answer_id`**), `integrasi_data_opd` (+`person_id`, `payload_hash`, `observed_at`, `verification_status`), `integrasi_opd_search_index` (+`person_id`; **hapus `survey_answer_id`**).
- **Tabel Baru (20 Tabel Terfokus — Zero Hardcoded OPD Tables):**
  1. `persons`
  2. `person_identifiers`
  3. `person_contacts`
  4. `person_educations`
  5. `person_employments`
  6. `person_credentials`
  7. `buildings`
  8. `building_ownerships`
  9. `person_domicile_histories`
  10. `opds` *(Master Instansi / Data Provider)*
  11. `opd_datasets` *(Dataset Registry)*
  12. `opd_dataset_connections` *(API / Excel / Webhook Channel Config)*
  13. `opd_dataset_schemas` *(Schema Version Registry)*
  14. `opd_dataset_fields` *(Dynamic Field Definition & Canonical Mapping)*
  15. `opd_ingestion_batches` *(Unified API Sync & Excel Import Batches)*
  16. `opd_dataset_records` *(Generic Raw + Mapped JSONB Storage)*
  17. `opd_dataset_record_histories` *(Append-Only Versioned Record History)*
  18. `opd_person_matches` *(NIK Matching Engine `persons` ↔ `opd_dataset_records`)*
  19. `person_data_conflicts`
  20. `survey_sync_logs`
- **Dihentikan (Deprecated & Dropped di Tahap E):** `building_owners` (0 baris), `building_owner_records` (0 baris).

---

## 2. Domain Population & Identity

### 2.1 `persons` (BARU — Golden Master Penduduk)
- **Tanggung Jawab:** Menyimpan identitas inti tunggal per individu (1 manusia = 1 `person_id`) lintas Surveyor dan lintas OPD.
- **Alasan Diperlukan:** Menghilangkan duplikasi penduduk, memisahkan identitas individu dari keanggotaan KK, dan memungkinkan penduduk dari OPD tetap tercatat meski belum disurvei.
- **Pencegahan Duplikasi:** Partial unique index pada `primary_nik` untuk NIK permanen aktif + mekanisme merge (`merged_into_person_id`).

| Kolom | Tipe Data | Nullable | Default | Keterangan |
|---|---|---:|---|---|
| `id` | `BIGSERIAL` | NO | auto | Primary Key internal |
| `person_uuid` | `UUID` | NO | `gen_random_uuid()` | Unique identifier aman untuk API/eksternal |
| `primary_nik` | `TEXT` | YES | NULL | NIK aktif **terenkripsi AES-256** (Laravel `encrypted` cast) |
| `primary_nik_hash` | `CHAR(64)` | YES | NULL | **Blind Index HMAC-SHA256** dari NIK bersih (untuk exact-match & unique constraint) |
| `primary_nik_masked` | `VARCHAR(16)` | YES | NULL | Format tersamar `1471********0001` untuk tampilan list tanpa dekripsi |
| `is_nik_temporary` | `BOOLEAN` | NO | `false` | `true` jika memakai NIK sementara (`00...`) |
| `nik_verification_status` | `VARCHAR(30)` | NO | `'unverified'` | `unverified`, `temporary`, `invalid_format`, `verified_dukcapil`, `conflict` |
| `full_name` | `VARCHAR(255)` | NO | - | Nama lengkap terstandar |
| `gender` | `VARCHAR(5)` | YES | NULL | `'L'` atau `'P'` |
| `birth_date` | `DATE` | YES | NULL | Tanggal lahir terstandar ISO `YYYY-MM-DD` |
| `birth_date_raw` | `VARCHAR(50)` | YES | NULL | Nilai mentah jika gagal parsing (menyelamatkan 7 record eksisting) |
| `religion` | `VARCHAR(50)` | YES | NULL | Agama |
| `is_pekanbaru_resident` | `BOOLEAN` | YES | NULL | Status warga Pekanbaru (`true`/`false`) |
| `vital_status` | `VARCHAR(20)` | NO | `'alive'` | `alive`, `deceased`, `unknown` |
| `deceased_at` | `DATE` | YES | NULL | Tanggal wafat (jika ada) |
| `identity_status` | `VARCHAR(30)` | NO | `'active'` | `active`, `merged`, `suspected_duplicate`, `archived` |
| `merged_into_person_id` | `BIGINT` | YES | NULL | FK → `persons.id` (jika record di-merge ke master lain) |
| `is_surveyed` | `BOOLEAN` | NO | `false` | `true` jika pernah terdata lewat survei lapangan |
| `primary_source_type` | `VARCHAR(30)` | NO | `'surveyor'` | `surveyor`, `opd_api`, `opd_excel`, `admin_manual` |
| `primary_source_record_id` | `BIGINT` | YES | NULL | Referensi record sumber utama (misal `form_answers.id`) |
| `last_verified_at` | `TIMESTAMP` | YES | NULL | Waktu verifikasi terakhir |
| `created_by` | `BIGINT` | YES | NULL | FK → `users.id` |
| `created_at` / `updated_at` / `deleted_at` | `TIMESTAMP` | YES | NULL | Timestamps & SoftDeletes |

- **Constraints & Indexes:**
  - `PK (id)`, `UNIQUE (person_uuid)`
  - `UNIQUE INDEX uq_persons_primary_nik_hash_active ON persons (primary_nik_hash) WHERE primary_nik_hash IS NOT NULL AND is_nik_temporary = false AND deleted_at IS NULL AND identity_status = 'active'`
  - `INDEX idx_persons_primary_nik_hash (primary_nik_hash)`
  - `INDEX idx_persons_full_name (full_name)`
  - `INDEX idx_persons_identity_status (identity_status, is_surveyed)`

### 2.2 `person_identifiers` (BARU — Histori NIK & Multi-Identifier)
- **Tanggung Jawab:** Menyimpan riwayat perubahan/koreksi NIK (termasuk NIK sementara `00...` yang di-upgrade ke NIK resmi) serta identifier eksternal per OPD.

| Kolom | Tipe Data | Nullable | Default | Keterangan |
|---|---|---:|---|---|
| `id` | `BIGSERIAL` | NO | auto | PK |
| `person_id` | `BIGINT` | NO | - | FK → `persons.id` |
| `identifier_type` | `VARCHAR(40)` | NO | - | `nik`, `temporary_nik`, `bpjs_no`, `dtks_id`, `other` |
| `identifier_value` | `TEXT` | NO | - | Nilai identifier **terenkripsi AES-256** |
| `identifier_hash` | `CHAR(64)` | NO | - | **Blind Index HMAC-SHA256** untuk exact-match |
| `identifier_masked` | `VARCHAR(32)` | YES | NULL | Versi tersamar untuk tampilan aman |
| `is_primary` | `BOOLEAN` | NO | `false` | Penanda identifier utama untuk tipe tsb |
| `status` | `VARCHAR(30)` | NO | `'active'` | `active`, `superseded`, `revoked`, `conflict` |
| `verification_status` | `VARCHAR(30)` | NO | `'unverified'` | `unverified`, `verified`, `conflict` |
| `source_type` | `VARCHAR(30)` | NO | `'surveyor'` | Asal identifier |
| `source_id` | `BIGINT` | YES | NULL | `opd_data_sources.id` / `forms.id` |
| `source_record_id` | `BIGINT` | YES | NULL | ID record asal |
| `effective_from` | `TIMESTAMP` | YES | NULL | Mulai berlaku |
| `effective_to` | `TIMESTAMP` | YES | NULL | Berakhir berlaku (saat dikoreksi/upgrade) |
| `created_at` / `updated_at` | `TIMESTAMP` | YES | NULL | Timestamps |

- **Indexes:** `INDEX (person_id, identifier_type, status)`, `INDEX (identifier_type, identifier_value)`, partial `UNIQUE (identifier_type, identifier_value) WHERE status = 'active' AND identifier_type = 'nik'`.

### 2.3 `person_contacts` (BARU — Kontak Penduduk)
- **Tanggung Jawab:** Menyimpan nomor HP/WA/email penduduk (1:N) dengan provenance agar update dari survei/OPD tidak menghapus nomor kontak sebelumnya.

| Kolom | Tipe Data | Nullable | Default | Keterangan |
|---|---|---:|---|---|
| `id` | `BIGSERIAL` | NO | auto | PK |
| `person_id` | `BIGINT` | NO | - | FK → `persons.id` |
| `contact_type` | `VARCHAR(20)` | NO | `'phone'` | `phone`, `whatsapp`, `email` |
| `contact_value` | `VARCHAR(100)` | NO | - | Nomor/email terstandar |
| `is_primary` | `BOOLEAN` | NO | `true` | Kontak utama |
| `is_verified` | `BOOLEAN` | NO | `false` | Status verifikasi |
| `source_type` | `VARCHAR(30)` | NO | `'surveyor'` | Provenance |
| `source_record_id` | `BIGINT` | YES | NULL | `form_answers.id` / ID OPD |
| `observed_at` | `TIMESTAMP` | YES | NULL | Waktu pencatatan |
| `created_at` / `updated_at` / `deleted_at` | `TIMESTAMP` | YES | NULL | Timestamps |

- **Constraints:** `UNIQUE (person_id, contact_type, contact_value) WHERE deleted_at IS NULL`.

### 2.4 `person_educations` (BARU — Pendidikan & Histori Pendidikan)
- **Kolom:** `id` (PK), `person_id` (FK → `persons.id`), `education_level` (`VARCHAR(100)`), `major` (`VARCHAR(150)` nullable), `is_current` (`BOOLEAN` default `true`), `effective_at` (`DATE` nullable), `form_answer_id` (FK nullable → `form_answers.id`), `source_type` (`VARCHAR(30)`), `observed_at` (`TIMESTAMP`), `created_at`, `updated_at`.
- **Index:** `INDEX (person_id, is_current)`, `INDEX (education_level)`.

### 2.5 `person_employments` (BARU — Status Kerja & Pengalaman Kerja)
- **Kolom:** `id` (PK), `person_id` (FK → `persons.id`), `record_kind` (`VARCHAR(20)`: `'current_status'` \| `'work_experience'`), `employment_status` (`VARCHAR(100)` nullable — dari `status_bekerja`), `occupation_type` (`VARCHAR(150)` nullable — dari `jenis_pekerjaan`), `company_name` (`VARCHAR(200)` nullable), `job_title` (`VARCHAR(150)` nullable), `start_year` (`SMALLINT` nullable), `end_year` (`SMALLINT` nullable), `is_current` (`BOOLEAN` default `false`), `form_answer_id` (FK nullable), `source_type` (`VARCHAR(30)`), `observed_at` (`TIMESTAMP`), `created_at`, `updated_at`.
- **Index:** `INDEX (person_id, record_kind, is_current)`, `INDEX (employment_status)`.

### 2.6 `person_credentials` (BARU — Riwayat Pelatihan & Sertifikasi)
- **Kolom:** `id` (PK), `person_id` (FK → `persons.id`), `credential_type` (`VARCHAR(20)`: `'training'` \| `'certification'`), `title` (`VARCHAR(255)`), `issuer` (`VARCHAR(255)` nullable — normalisasi `penyelenggara` / `penerbit` / `lembaga_penerbit`), `issued_year` (`SMALLINT` nullable — normalisasi `tahun` / `tahun_terbit`), `form_answer_id` (FK nullable), `source_type` (`VARCHAR(30)`), `observed_at` (`TIMESTAMP`), `created_at`, `updated_at`.
- **Index:** `INDEX (person_id, credential_type)`.

---

## 3. Domain Household & Family

### 3.1 `kks` (DIKEMBANGKAN)
- **Pertahankan:** `id` (PK), `no_kk` (`VARCHAR(255)` UNIQUE — dipertahankan selama masa transisi hingga seluruh konsumen beralih ke `no_kk_hash`), `created_at`, `updated_at`.
- **Tambahkan:**
  - `no_kk_encrypted` (`TEXT` NULLABLE) — Nomor KK **terenkripsi AES-256**.
  - `no_kk_hash` (`CHAR(64)` NULLABLE, UNIQUE) — **Blind Index HMAC-SHA256** dari Nomor KK bersih.
  - `no_kk_masked` (`VARCHAR(16)` NULLABLE) — Format tersamar `1471********0001`.
  - `is_kk_temporary` (`BOOLEAN` NOT NULL DEFAULT `false`) — penanda `no_kk` prefix `00` / `TEMP-KK-*` / `RECOVER-KK-*` / non-16 digit.
  - `head_of_household_person_id` (`BIGINT` NULLABLE FK → `persons.id`) — kepala keluarga aktif.
  - `head_presence_status` (`VARCHAR(50)` NULLABLE) — menampung `status_keberadaan_kepala_keluarga` dari elemen KK.
  - `status` (`VARCHAR(20)` NOT NULL DEFAULT `'active'`) — `active`, `dissolved`, `merged`.
  - `deleted_at` (`TIMESTAMP` NULLABLE) — SoftDeletes agar KK historis tidak pernah di-hard-delete.

### 3.2 `kk_anggotas` (DIKEMBANGKAN — Keanggotaan KK Temporal)
- **Tambahkan:**
  - `person_id` (`BIGINT` NULLABLE saat backfill → `NOT NULL` setelah backfill, FK → `persons.id`)
  - `building_id` (`BIGINT` NULLABLE FK → `buildings.id`)
  - `kecamatan_id` (`BIGINT` NULLABLE FK → `kecamatan.id`)
  - `kelurahan_id` (`BIGINT` NULLABLE FK → `kelurahan.id`)
  - `is_current` (`BOOLEAN` NOT NULL DEFAULT `true`) — hanya 1 keanggotaan aktif per `(person_id, kk_id)`
  - `membership_status` (`VARCHAR(30)` NOT NULL DEFAULT `'active'`) — `active`, `moved_out`, `deceased`, `split_kk`, `corrected`
  - `effective_from` (`TIMESTAMP` NULLABLE)
  - `effective_to` (`TIMESTAMP` NULLABLE)
- **Hapus (Tahap E setelah code cutover):** `survey_answer_id` (dan index `kk_anggotas_survey_answer_id_index`).
- **Pertahankan Selama Masa Transisi:** Kolom profil lama (`nik`, `nama`, `jk`, `tgl_lahir`, `agama`, `kelurahan`, `kecamatan`, dll.) tetap dipertahankan dan disinkronkan oleh `PopulationSyncService` hingga seluruh 36 file konsumen dialihkan ke `persons` + `buildings`.
- **Constraint Baru:**
  - `UNIQUE INDEX uq_kk_anggotas_active_person_kk ON kk_anggotas (person_id, kk_id) WHERE is_current = true AND deleted_at IS NULL`
  - `INDEX idx_kk_anggotas_person_current (person_id, is_current)`
  - `INDEX idx_kk_anggotas_wilayah_ids (kecamatan_id, kelurahan_id, rw, rt)`

---

## 4. Domain Building, Address & Domicile History

### 4.1 `buildings` (BARU — Master Bangunan & Alamat Fisik)
- **Tanggung Jawab:** Merepresentasikan entitas fisik bangunan & alamatnya secara independen dari event survei, mendukung 1 bangunan : N KK dan 1 bangunan : N survei dari waktu ke waktu.

| Kolom | Tipe Data | Nullable | Default | Keterangan |
|---|---|---:|---|---|
| `id` | `BIGSERIAL` | NO | auto | PK |
| `building_uuid` | `UUID` | NO | `gen_random_uuid()` | Unique identifier |
| `latest_form_answer_id` | `BIGINT` | YES | NULL | FK → `form_answers.id` (survei terbaru bangunan ini) |
| `kecamatan_id` | `BIGINT` | YES | NULL | FK → `kecamatan.id` |
| `kelurahan_id` | `BIGINT` | YES | NULL | FK → `kelurahan.id` |
| `regional_rw_id` | `BIGINT` | YES | NULL | FK → `regional_rws.id` |
| `map_block_id` | `BIGINT` | YES | NULL | FK → `map_blocks.id` |
| `rw` / `rt` | `VARCHAR(10)` | YES | NULL | Nomor RW & RT |
| `full_address` | `TEXT` | YES | NULL | `informasi_alamat.alamat_lengkap` |
| `address_notes` | `TEXT` | YES | NULL | `informasi_alamat.keterangan_alamat` |
| `koordinat` | `VARCHAR(100)` | YES | NULL | String `"lat, lng"` |
| `latitude` / `longitude` | `NUMERIC(10,8)` / `NUMERIC(11,8)` | YES | NULL | Koordinat desimal |
| `point_koordinat` | `geography(Point, 4326)` | YES | NULL | PostGIS geography (GIST indexed) |
| `building_type` | `VARCHAR(100)` | YES | NULL | `informasi_bangunan.jenis_bangunan` |
| `building_sub_type` | `VARCHAR(100)` | YES | NULL | `informasi_bangunan.sub_jenis_bangunan` |
| `occupancy_status` | `VARCHAR(50)` | YES | NULL | `informasi_bangunan.status_hunian` |
| `habitability_status` | `VARCHAR(50)` | YES | NULL | `informasi_bangunan.kelayakan_bangunan` |
| `land_area_m2` | `NUMERIC(12,2)` | YES | NULL | `informasi_bangunan.luasan_tanah` |
| `building_area_m2` | `NUMERIC(12,2)` | YES | NULL | `informasi_bangunan.luasan_bangunan` |
| `electricity_va` | `VARCHAR(50)` | YES | NULL | `informasi_bangunan.daya_listrik` |
| `imb_pbg_status` | `VARCHAR(50)` | YES | NULL | `informasi_bangunan.imb_pbg` |
| `land_ownership_status` | `VARCHAR(100)` | YES | NULL | `informasi_bangunan.status_kepemilikan_tanah` |
| `building_ownership_status` | `VARCHAR(100)` | YES | NULL | `informasi_bangunan.status_kepemilikan_bangunan` |
| `survey_pbb_nop` | `VARCHAR(30)` | YES | NULL | `verifikasi_data_pbb.nop` (hasil lapangan survei) |
| `survey_pbb_taxpayer_name` | `VARCHAR(255)` | YES | NULL | `verifikasi_data_pbb.nama_wp` (hasil lapangan survei) |
| `survey_pbb_notes` | `TEXT` | YES | NULL | `verifikasi_data_pbb.keterangan_nop` |
| `survey_pdam_customer_no` | `VARCHAR(50)` | YES | NULL | `verifikasi_data_pdam.nomor_pelanggan_pdam` (hasil lapangan survei) |
| `survey_pdam_owner_name` | `VARCHAR(255)` | YES | NULL | `verifikasi_data_pdam.nama_pemilik_sambungan` |
| `family_count` | `INTEGER` | NO | `0` | Jumlah KK aktif di bangunan |
| `occupant_count` | `INTEGER` | NO | `0` | Jumlah penghuni aktif di bangunan |
| `last_surveyed_at` | `TIMESTAMP` | YES | NULL | Waktu survei terakhir |
| `created_at` / `updated_at` / `deleted_at` | `TIMESTAMP` | YES | NULL | Timestamps & SoftDeletes |

- **Indexes:** `GIST (point_koordinat)`, `INDEX (kecamatan_id, kelurahan_id, rw, rt)`, `INDEX (map_block_id)`, `INDEX (latest_form_answer_id)`, `INDEX (occupancy_status, building_type)`.
- **Alter pada `form_answer_locations`:** Tambah kolom `building_id BIGINT NULLABLE REFERENCES buildings(id)` + index `idx_fal_building_id` (menjaga kompatibilitas penuh dengan seluruh query GIS & MVT eksisting!).

### 4.2 `building_ownerships` (BARU — Menggantikan `building_owners` & `building_owner_records`)
- **Kolom:** `id` (PK), `building_id` (FK → `buildings.id`), `person_id` (FK nullable → `persons.id`), `owner_nik` (`VARCHAR(16)` nullable), `owner_name` (`VARCHAR(255)` nullable), `ownership_scope` (`VARCHAR(20)`: `'building'` \| `'land'` \| `'both'`), `ownership_status` (`VARCHAR(100)` — e.g. `Milik Sendiri`, `Kontrak/Sewa`, `SHM`), `is_current` (`BOOLEAN` default `true`), `effective_from` (`TIMESTAMP`), `effective_to` (`TIMESTAMP` nullable), `form_answer_id` (FK nullable → `form_answers.id`), `source_type` (`VARCHAR(30)`), `created_at`, `updated_at`.
- **Indexes:** `INDEX (building_id, is_current)`, `INDEX (person_id)`, `INDEX (owner_nik)`.

### 4.3 `person_domicile_histories` (BARU — Riwayat Domisili Terstruktur)
- **Tanggung Jawab:** Menggantikan `kk_anggotas.riwayat_menetap` (JSONB string) menjadi log temporal relasional untuk perpindahan alamat/bangunan tanpa memutasi `form_answers.answers`.
- **Kolom:** `id` (PK), `person_id` (FK → `persons.id`), `building_id` (FK nullable → `buildings.id`), `kk_id` (FK nullable → `kks.id`), `form_answer_id` (FK nullable → `form_answers.id`), `kecamatan_id` (FK nullable), `kelurahan_id` (FK nullable), `rw` (`VARCHAR(10)`), `rt` (`VARCHAR(10)`), `address_snapshot` (`TEXT`), `koordinat_snapshot` (`VARCHAR(100)`), `event_type` (`VARCHAR(30)`: `'initial_survey'`, `'moved_in'`, `'moved_out'`, `'address_corrected'`, `'opd_update'`), `is_current` (`BOOLEAN` default `true`), `effective_from` (`TIMESTAMP` NOT NULL), `effective_to` (`TIMESTAMP` nullable), `recorded_by` (FK nullable → `users.id`), `source_type` (`VARCHAR(30)`), `notes` (`TEXT` nullable), `created_at`, `updated_at`.
- **Indexes:** `UNIQUE INDEX uq_domicile_current_person ON person_domicile_histories (person_id) WHERE is_current = true`, `INDEX (person_id, effective_from DESC)`, `INDEX (building_id, is_current)`, `INDEX (kelurahan_id, rw, rt)`.

---

## 5. Domain Dynamic Multi-OPD & Multi-Dataset Integration, History & Governance

> **Revisi Arsitektur:** Seluruh tabel khusus per instansi (`opd_pbb_objects`, `opd_pdam_accounts`, `opd_social_assistances`) **DIBATALKAN** dan digantikan oleh mesin **Dynamic Multi-OPD & Multi-Dataset Integration** di bawah ini (spesifikasi lengkap di [OPD_MULTI_DATASET_ARCHITECTURE.md](./OPD_MULTI_DATASET_ARCHITECTURE.md)).

### 5.1 `opds` (BARU — Master Organisasi / Data Provider)
- **Kolom:** `id` (`BIGSERIAL` PK), `code` (`VARCHAR(50)` UNIQUE), `name` (`VARCHAR(150)` NOT NULL), `short_name` (`VARCHAR(50)` nullable), `description` (`TEXT` nullable), `contact_email` (`VARCHAR(150)` nullable), `is_active` (`BOOLEAN` default `true`), `created_by` (FK → `users.id`), `created_at`, `updated_at`, `deleted_at`.

### 5.2 `opd_datasets` (BARU — Dataset Registry)
- **Kolom:** `id` (`BIGSERIAL` PK), `opd_id` (`BIGINT` FK → `opds.id`), `legacy_opd_data_source_id` (`INTEGER` nullable FK → `opd_data_sources.id`), `code` (`VARCHAR(80)` UNIQUE), `name` (`VARCHAR(150)` NOT NULL), `description` (`TEXT` nullable), `category` (`VARCHAR(60)` nullable), `integration_channel` (`VARCHAR(20)`: `'api'`, `'excel'`, `'hybrid'`, `'callback'`), `has_nik_attribute` (`BOOLEAN` default `true`), `record_identity_strategy` (`VARCHAR(30)`: `'source_record_key'`, `'nik'`, `'composite_key'`, `'row_hash'`), `record_identity_fields` (`JSONB` nullable), `history_policy` (`VARCHAR(30)` default `'version_on_change'`: `'version_on_change'`, `'append_only'`, `'overwrite_latest'`), `retention_days` (`INTEGER` nullable), `sensitivity_level` (`VARCHAR(30)` default `'confidential'`: `'public'`, `'internal'`, `'confidential'`, `'restricted_pii'`), `active_schema_version_id` (`BIGINT` nullable FK → `opd_dataset_schemas.id`), `is_active` (`BOOLEAN` default `true`), `last_synced_at` (`TIMESTAMP` nullable), `created_by` (FK → `users.id`), `created_at`, `updated_at`, `deleted_at`.
- **Indexes:** `UNIQUE (code)`, `INDEX (opd_id, is_active)`, `INDEX (integration_channel, is_active)`.

### 5.3 `opd_dataset_connections` (BARU — Integration Channel Config per Dataset)
- **Kolom:** `id` (`BIGSERIAL` PK), `dataset_id` (`BIGINT` FK → `opd_datasets.id`), `channel_type` (`VARCHAR(20)`: `'api'`, `'excel'`, `'webhook'`), `base_url` (`VARCHAR(500)` nullable), `endpoint_path` (`VARCHAR(500)` nullable), `http_method` (`VARCHAR(10)` default `'GET'`), `auth_type` (`VARCHAR(30)` nullable — `NONE`, `BEARER`, `API_KEY`, `BASIC`, `OAUTH2_CLIENT`), `auth_credentials` (`TEXT` nullable — **terenkripsi via `Crypt::encryptString`**), `callback_secret` (`TEXT` nullable — **terenkripsi**), `custom_headers` (`JSONB` nullable), `query_params_template` (`JSONB` nullable), `request_body_template` (`JSONB` nullable), `fetch_mode` (`VARCHAR(30)` nullable — `by_nik`, `paginated_list`, `full_pull`, `incremental_pull`), `pagination_config` (`JSONB` nullable), `response_data_path` (`VARCHAR(255)` nullable), `exist_condition` (`JSONB` nullable), `rate_limit_per_minute` (`INTEGER` default `60`), `timeout_seconds` (`INTEGER` default `30`), `retry_limit` (`SMALLINT` default `3`), `retry_backoff_seconds` (`INTEGER` default `10`), `schedule_cron` (`VARCHAR(50)` nullable), `excel_config` (`JSONB` nullable — default sheet, header row, duplicate handling), `is_active` (`BOOLEAN` default `true`), `created_at`, `updated_at`.
- **Indexes:** `INDEX (dataset_id, channel_type, is_active)`.

### 5.4 `opd_dataset_schemas` (BARU — Schema Version Registry)
- **Kolom:** `id` (`BIGSERIAL` PK), `dataset_id` (`BIGINT` FK → `opd_datasets.id`), `version` (`INTEGER` NOT NULL), `status` (`VARCHAR(20)` default `'draft'`: `'draft'`, `'active'`, `'deprecated'`), `schema_hash` (`CHAR(64)` NOT NULL), `change_summary` (`TEXT` nullable), `compatibility_mode` (`VARCHAR(30)` default `'backward_compatible'`: `'backward_compatible'`, `'breaking'`), `created_by` (FK → `users.id`), `activated_at` (`TIMESTAMP` nullable), `created_at`, `updated_at`.
- **Constraints:** `UNIQUE (dataset_id, version)`.

### 5.5 `opd_dataset_fields` (BARU — Dynamic Field Definition & Canonical Mapping)
- **Kolom:** `id` (`BIGSERIAL` PK), `schema_id` (`BIGINT` FK → `opd_dataset_schemas.id`), `source_field_name` (`VARCHAR(255)` NOT NULL — header Excel atau JSON path API), `field_key` (`VARCHAR(100)` NOT NULL), `display_label` (`VARCHAR(150)` NOT NULL), `data_type` (`VARCHAR(30)` NOT NULL — `string`, `integer`, `decimal`, `boolean`, `date`, `datetime`, `json`, `nik`, `nop`, `phone`), `date_format` (`VARCHAR(50)` nullable), `is_nullable` (`BOOLEAN` default `true`), `is_required` (`BOOLEAN` default `false`), `is_identity_key` (`BOOLEAN` default `false`), `is_nik_field` (`BOOLEAN` default `false`), `is_matchable` (`BOOLEAN` default `false`), `is_searchable_facet` (`BOOLEAN` default `false`), `canonical_attribute` (`VARCHAR(80)` nullable — e.g. `canonical.nik`, `canonical.nop`, `canonical.phone`), `validation_rules` (`JSONB` nullable), `transform_rules` (`JSONB` nullable), `ordering` (`INTEGER` default `0`), `created_at`, `updated_at`.
- **Constraints:** `UNIQUE (schema_id, field_key)`.

### 5.6 `opd_ingestion_batches` (BARU — Unified API Sync & Excel Import Batches)
- **Kolom:** `id` (`BIGSERIAL` PK), `batch_uuid` (`UUID` UNIQUE NOT NULL), `dataset_id` (`BIGINT` FK → `opd_datasets.id`), `schema_id` (`BIGINT` FK → `opd_dataset_schemas.id`), `channel_type` (`VARCHAR(20)`: `'api'`, `'excel'`, `'callback'`), `trigger_type` (`VARCHAR(25)`: `'manual'`, `'scheduled'`, `'webhook'`, `'reprocess'`), `status` (`VARCHAR(20)`: `'pending'`, `'validating'`, `'processing'`, `'completed'`, `'partial_failed'`, `'failed'`), `source_file_name` (`VARCHAR(255)` nullable), `source_file_path` (`VARCHAR(500)` nullable), `source_file_hash` (`CHAR(64)` nullable), `sheet_name` (`VARCHAR(150)` nullable), `header_row` (`INTEGER` nullable), `total_rows` (`INTEGER` default `0`), `new_count` (`INTEGER` default `0`), `updated_count` (`INTEGER` default `0`), `unchanged_count` (`INTEGER` default `0`), `not_found_count` (`INTEGER` default `0`), `invalid_count` (`INTEGER` default `0`), `error_count` (`INTEGER` default `0`), `error_summary` (`JSONB` nullable), `initiated_by` (FK nullable → `users.id`), `started_at`, `completed_at`, `duration_seconds` (`INTEGER` nullable), `created_at`, `updated_at`.
- **Indexes:** `INDEX (dataset_id, created_at DESC)`, `INDEX (status)`, `INDEX (source_file_hash)`.

### 5.7 `opd_dataset_records` (BARU — Generic Raw + Mapped Record Storage)
- **Kolom:** `id` (`BIGSERIAL` PK), `dataset_id` (`BIGINT` FK → `opd_datasets.id`), `schema_id` (`BIGINT` FK → `opd_dataset_schemas.id`), `latest_batch_id` (`BIGINT` FK → `opd_ingestion_batches.id`), `source_record_key` (`VARCHAR(255)` NOT NULL), `extracted_nik` (`VARCHAR(32)` nullable — NULL untuk dataset tanpa NIK), `raw_payload` (`JSONB` NOT NULL — payload asli utuh, tidak pernah dihapus), `mapped_payload` (`JSONB` NOT NULL — hasil mapping & casting sesuai `schema_id`), `payload_hash` (`CHAR(64)` NOT NULL), `record_status` (`VARCHAR(20)` default `'active'`: `'active'`, `'invalid'`, `'not_found'`, `'deprecated'`, `'superseded'`), `validation_status` (`VARCHAR(20)` default `'valid'`: `'valid'`, `'warning'`, `'invalid'`), `validation_errors` (`JSONB` nullable), `match_status` (`VARCHAR(20)` default `'unmatched'`: `'not_applicable'`, `'unmatched'`, `'matched'`, `'ambiguous'`, `'conflict'`), `observed_at` (`TIMESTAMP` NOT NULL), `first_ingested_at` (`TIMESTAMP` NOT NULL), `last_synced_at` (`TIMESTAMP` NOT NULL), `created_at`, `updated_at`, `deleted_at`.
- **Constraints & Indexes:**
  - `UNIQUE INDEX uq_opd_dataset_record_key ON opd_dataset_records (dataset_id, source_record_key) WHERE deleted_at IS NULL`
  - `INDEX idx_opd_records_nik (extracted_nik) WHERE extracted_nik IS NOT NULL`
  - `INDEX idx_opd_records_dataset_match (dataset_id, match_status, record_status)`
  - `GIN INDEX idx_opd_records_mapped_gin ON opd_dataset_records USING GIN (mapped_payload)`

### 5.8 `opd_dataset_record_histories` (BARU — Append-Only Versioned History)
- **Kolom:** `id` (`BIGSERIAL` PK), `record_id` (`BIGINT` FK → `opd_dataset_records.id`), `dataset_id` (`BIGINT` FK → `opd_datasets.id`), `schema_id` (`BIGINT` FK → `opd_dataset_schemas.id`), `batch_id` (`BIGINT` FK → `opd_ingestion_batches.id`), `version_no` (`INTEGER` NOT NULL), `change_type` (`VARCHAR(20)`: `'created'`, `'updated'`, `'reprocessed'`, `'deprecated'`), `payload_hash` (`CHAR(64)` NOT NULL), `raw_payload` (`JSONB` NOT NULL), `mapped_payload` (`JSONB` NOT NULL), `diff_summary` (`JSONB` nullable), `observed_at` (`TIMESTAMP` NOT NULL), `created_at` (`TIMESTAMP` NOT NULL).
- **Indexes:** `INDEX (record_id, version_no DESC)`, `INDEX (dataset_id, observed_at DESC)`.

### 5.9 `opd_person_matches` (BARU — NIK Matching Engine Bridge)
- **Kolom:** `id` (`BIGSERIAL` PK), `person_id` (`BIGINT` nullable FK → `persons.id`), `record_id` (`BIGINT` FK → `opd_dataset_records.id`), `dataset_id` (`BIGINT` FK → `opd_datasets.id`), `matched_nik` (`VARCHAR(16)` nullable), `match_method` (`VARCHAR(30)`: `'exact_nik'`, `'identifier_history_nik'`, `'manual_verified'`, `'alternative_policy'`), `match_status` (`VARCHAR(20)`: `'matched'`, `'unmatched'`, `'ambiguous'`, `'conflict'`, `'rejected'`, `'needs_review'`), `confidence_score` (`NUMERIC(5,2)` default `100.00`), `candidate_person_ids` (`JSONB` nullable), `is_active` (`BOOLEAN` default `true`), `verified_by` (FK nullable → `users.id`), `verified_at` (`TIMESTAMP` nullable), `notes` (`TEXT` nullable), `created_at`, `updated_at`.
- **Indexes:** `INDEX (person_id, dataset_id, is_active)`, `INDEX (record_id, is_active)`, `INDEX (dataset_id, match_status)`, `INDEX (matched_nik)`.

### 5.10 Kompatibilitas Tabel OPD Eksisting (`integrasi_data_opd` VIEW & `integrasi_opd_search_index`)
- **`integrasi_data_opd` → PostgreSQL Compatibility VIEW (Tanpa Dual-Write):** Setelah data `integrasi_data_opd` dimigrasikan ke `opd_dataset_records` & `opd_person_matches`, tabel fisik `integrasi_data_opd` diganti menjadi **PostgreSQL VIEW** yang memproyeksikan data dari `opd_dataset_records` JOIN `opd_datasets` LEFT JOIN `opd_person_matches` (menjaga kompatibilitas baca query lama tanpa beban dual-write).
- **`integrasi_opd_search_index` (Dipertahankan & Dikembangkan untuk GIS Facets):** Tambah `person_id` (FK nullable), `dataset_id` (FK nullable → `opd_datasets.id`), `record_id` (FK nullable → `opd_dataset_records.id`), `nik_hash` (`CHAR(64)` nullable). Recreate `uq_opd_search_entry` & `idx_opd_search_lookup` menggunakan `form_answer_id`, lalu hapus kolom `survey_answer_id` pada Tahap E.
- **Catatan Enkripsi pada `opd_dataset_records` & `opd_person_matches`:** Kolom `extracted_nik` dan `matched_nik` disimpan terenkripsi AES-256 (`TEXT`) dilengkapi kolom blind index `extracted_nik_hash` (`CHAR(64)`) dan `matched_nik_hash` (`CHAR(64)`) untuk pencocokan exact-match terhadap `persons.primary_nik_hash`.

### 5.11 `person_data_conflicts` (BARU — Resolusi Konflik Lintas Sumber)
- **Kolom:** `id` (PK), `person_id` (FK → `persons.id`), `dataset_id` (FK nullable → `opd_datasets.id`), `record_id` (FK nullable → `opd_dataset_records.id`), `domain` (`VARCHAR(40)` — `identity`, `domicile`, `opd_attribute`), `field_name` (`VARCHAR(60)`), `source_a_type` (`VARCHAR(40)`), `source_a_record_id` (`BIGINT` nullable), `source_a_value` (`TEXT` nullable), `source_b_type` (`VARCHAR(40)`), `source_b_record_id` (`BIGINT` nullable), `source_b_value` (`TEXT` nullable), `status` (`VARCHAR(30)` default `'open'`), `resolved_by` (FK nullable → `users.id`), `resolved_at` (`TIMESTAMP` nullable), `resolution_note` (`TEXT` nullable), `created_at`, `updated_at`.
- **Indexes:** `INDEX (status, domain)`, `INDEX (person_id, status)`.

### 5.12 `survey_sync_logs` (BARU — Kontrol Idempotensi & Rekonsiliasi Sinkronisasi Survei)
- **Kolom:** `id` (PK), `form_answer_id` (FK → `form_answers.id`), `sync_version` (`INTEGER` default `1`), `payload_hash` (`CHAR(64)`), `status` (`VARCHAR(20)` — `pending`, `processing`, `completed`, `failed`, `skipped`), `attempts` (`SMALLINT` default `0`), `entities_summary` (`JSONB` nullable), `error_message` (`TEXT` nullable), `last_synced_at` (`TIMESTAMP` nullable), `created_at`, `updated_at`.
- **Constraints:** `UNIQUE (form_answer_id)`, `INDEX (status, updated_at)`.
