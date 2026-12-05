# Inventaris Data Sensitif (Sensitive Data Inventory)

> [!NOTE]
> Hasil audit **READ-ONLY** langsung terhadap basis data PostgreSQL aktual (`db_sidak`) dan seluruh codebase repositori pada tanggal **22 November 2026**.

---

## 1. Ringkasan Kuantitatif Paparan Data Sensitif (Database Live `db_sidak`)

| # | Tabel / View / Lokasi Storage | Kolom / Path JSON | Jenis Data | Total Baris | Jumlah Terpapar Plaintext | Status Proteksi Saat Ini | Risiko |
|---:|---|---|---|---:|---:|---|---|
| 1 | `kk_anggotas` (BASE TABLE) | `nik` (`varchar(255)`, index `kk_anggotas_nik_index`) | NIK Warga | 173.188 | **173.188 (100%)** | Belum memiliki kolom `nik_encrypted`, `nik_hash`, `nik_masked`; FK `person_id` terhubung ke `persons.id`. | **KRITIS** |
| 2 | `kks` (BASE TABLE) | `no_kk` (`varchar(255)`, unique `kks_no_kk_unique`), `no_kk_encrypted`, `no_kk_hash`, `no_kk_masked` | Nomor KK | 52.805 | **52.805 (100% Dual-Stored)** | `no_kk_encrypted` (`Crypt::encryptString`) & `no_kk_hash` (`HMAC-SHA256`) terisi 100%, tetapi `Kk::applyEncryptedNoKk()` masih menulis plaintext ke kolom `no_kk` (`NOT NULL`). | **KRITIS** |
| 3 | `form_answers` (BASE TABLE) | `answers` (`jsonb`) -> `pendataan_kartu_keluarga[*].no_kk`, `anggota_keluarga[*].nik`, `informasi_bangunan.nik_kepemilikan_bangunan`, `informasi_alamat.nik_responden`, `kendaraan_bermotor[*].nik_pemilik_kendaraan`, root `nik` | NIK & No. KK di JSONB | 72.331 | **72.331 survei (~173.188 NIK + ~52.805 No. KK + ~30.473 NIK Pemilik Bangunan)** | 100% plaintext di dalam JSONB `answers`. Juga terekspos melalui compatibility view `survey_answers`. | **KRITIS** |
| 4 | `form_answers` (BASE TABLE) | `logs` (`jsonb`) | Jejak log historis survei | 72.331 | **2.134 baris mengandung NIK 16-digit plaintext** | `SurveyLogHelper` (`logNikRemoved`, `logNikAdded`, `logNikUpdated`, `moveNikToNewSurvey`) menulis NIK & No. KK mentah ke `logs`. | **TINGGI** |
| 5 | `form_answer_workflow_histories` (BASE TABLE) | `action_message` (`text`), `meta` (`jsonb`) | Histori workflow & pindah NIK | — | **2.511 baris mengandung NIK 16-digit plaintext** | Hasil restore dari `survey_answers.logs` dan penulisan `SurveyLogHelper`. | **TINGGI** |
| 6 | `mv_dashboard_data_warga_pku_facts_warga` (MATERIALIZED VIEW) | `nik` (`(member.val ->> 'nik'::text) AS nik`) | Proyeksi MV dari `form_answers.answers` | 173.188 | **173.187 baris (100% Plaintext)** | Didefinisikan di migrasi `2026_04_27_000001_create_optimized_mv_dashboard_data_warga_pku.php` baris 163. | **KRITIS** |
| 7 | `persons` (BASE TABLE) | `primary_nik` (`text`), `primary_nik_hash` (`char(64)`), `primary_nik_masked` (`varchar(16)`) | Golden Record NIK | 173.188 | **0 plaintext** | Terenkripsi via `PiiCryptoService` (`Crypt::encryptString`), fallback kunci ke `APP_KEY` jika `PII_BLIND_INDEX_KEY` kosong, belum ada header versi kunci (`v1:`). | **SEDANG** |
| 8 | `person_identifiers` (BASE TABLE) | `identifier_value` (`text`), `identifier_hash` (`char(64)`), `identifier_masked` (`varchar(32)`) | Histori NIK & Temp NIK | 173.188 | **0 plaintext** | Sama dengan `persons`, membutuhkan migrasi ke AES-256-GCM terversi dan key terpisah. | **SEDANG** |
| 9 | `building_ownerships` (BASE TABLE) | `owner_nik` (`text`), `owner_nik_hash` (`char(64)`), `owner_nik_masked` (`varchar(16)`) | NIK Pemilik Bangunan | 30.473 | **0 plaintext** | Terenkripsi via `BuildingSyncHandler::syncOwnership()` menggunakan `PiiCryptoService`. | **RENDAH/SEDANG** |
| 10 | `opd_dataset_records` (BASE TABLE) | `source_record_key` (`varchar(255)`), `extracted_nik` (`text`), `extracted_nik_hash` (`char(64)`), `extracted_nik_masked` (`varchar(16)`), `raw_payload` (`jsonb`), `mapped_payload` (`jsonb`) | Record Multi-OPD (Bapenda, Disnaker, UMKM, PUPR, Disperindag, dll.) | 41.815 | **39.373 `source_record_key = 'nik:<plaintext>'`; 41.815 (100%) JSONB `raw_payload` & `mapped_payload` berisi 16-digit plaintext NIK** | `extracted_nik` terenkripsi, tetapi `DatasetSchemaService::resolveSourceRecordKey()` menulis `'nik:'.$extractedNik` dan kedua kolom JSONB menyimpan salinan NIK plaintext. | **KRITIS** |
| 11 | `opd_dataset_record_histories` (BASE TABLE) | `raw_payload` (`jsonb`), `mapped_payload` (`jsonb`), `diff_summary` (`jsonb`) | Histori versi record OPD | 32.636 | **32.636 baris (100% berisi plaintext NIK di JSONB)** | Menyalin `raw_payload` dan `mapped_payload` apa adanya dari `opd_dataset_records`. | **KRITIS** |
| 12 | `integrasi_data_opd` (VIEW) & `integrasi_data_opd_legacy_archive` (BASE TABLE) | Proyeksi view `COALESCE(r.mapped_payload->>'nik', r.extracted_nik_masked, '') AS nik` | Compatibility View OPD | View: 41.815; Archive: 0 | **View mengekspos 100% plaintext NIK** | View di `2026_11_21_000007_contract_cleanup_population_hub.php` memprioritaskan `r.mapped_payload->>'nik'` yang masih plaintext. | **KRITIS** |
| 13 | `opd_person_matches` (BASE TABLE) | `matched_nik` (`text`), `matched_nik_hash` (`char(64)`), `matched_nik_masked` (`varchar(16)`) | Relasi matching OPD ke Person | ~41.815 | **0 plaintext** | Menggunakan `extracted_nik` (encrypted), `matched_nik_hash`, dan `matched_nik_masked`. | **RENDAH** |
| 14 | `opd_nik_sync_states` (BASE TABLE) | `nik_hash` (`char(64)`) | Cache TTL sync OPD per NIK | — | **0 plaintext** | Hanya menyimpan `nik_hash` (`char(64)`). | **RENDAH** |
| 15 | `integrasi_opd_search_index` (BASE TABLE) | `nik` (`varchar(16)` NOT NULL, unique `uq_opd_search_entry`), `nik_hash` (`char(64)`) | Indeks pencarian GIS & Facet OPD | 0 | **Skema memaksa `nik` NOT NULL**; `OpdFilterIndexerService` & `DatasetIngestionService` menulis NIK plaintext | Memerlukan alterasi agar `nik` tidak wajib/dihapus dan constraint diganti ke `nik_hash` / `person_id`. | **TINGGI** |
| 16 | `opd_callback_events` (BASE TABLE) | `nik` (`varchar(16)` NOT NULL), `payload` (`jsonb`) | Webhook masuk dari OPD | 0 | **Controller menulis NIK plaintext & raw webhook payload** | `OpdCallbackController.php:50` menulis NIK mentah ke kolom `nik` dan `payload`. | **TINGGI** |
| 17 | `temporary_niks` (BASE TABLE) | `nik` (`varchar(16)` UNIQUE) | NIK sementara sistem (`00`+`ym`+10 digit) | 357 | **357 identifier sintetis** | Bukan NIK Dukcapil asli, namun ikut dalam matching `kk_anggotas` dan `person_identifiers`; perlu `nik_hash` untuk konsistensi lookup. | **SEDANG** |
| 18 | `users` (BASE TABLE) | `nik` (`varchar(255)`) | NIK Akun Pengguna / Surveyor / Warga SSO | 98 (terisi) | **98 baris (100% Plaintext)** | Dipakai oleh `OAuthSSOPKUController`, `Api\AuthController`, `Api\UserController`, `Profile`, `PageSetProfile`, `WithFormDinamisAutoFill`. | **TINGGI** |
| 19 | `kependudukan_verification_logs` (BASE TABLE) | `responden_nik` (`varchar(30)`) | Log verifikasi/penolakan | 0 | **Skema & fitur ekspor CSV memakai NIK plaintext** | Harus menyimpan `responden_nik_masked` + `responden_nik_hash`. | **SEDANG** |
| 20 | `backup_db_surveyor.dump` & `storage/app/backups/` | File dump di root repo & `BackupService` (`pg_dump \| gzip`) | Backup Database Full | 1 file di root | **100% seluruh tabel PII plaintext tersimpan unencrypted di disk** | `backup_db_surveyor.dump` di root proyek dan `.sql.gz` di `storage/app/backups/database/` tidak terenkripsi. | **KRITIS** |

---

## 2. Diagram Entitas & Kolom Sensitif (ER Diagram)

```mermaid
erDiagram
    persons {
        bigint id PK
        uuid person_uuid UK
        text primary_nik "Encrypted (v0 legacy -> v1 GCM)"
        char_64 primary_nik_hash "HMAC-SHA-256 Blind Index"
        varchar_16 primary_nik_masked "1471********0001"
    }
    person_identifiers {
        bigint id PK
        bigint person_id FK
        varchar_40 identifier_type "nik | temporary_nik"
        text identifier_value "Encrypted"
        char_64 identifier_hash "HMAC-SHA-256"
    }
    kks {
        bigint id PK
        varchar_255 no_kk "PLAINTEXT DUAL-WRITE (Target: Hapus/Null)"
        text no_kk_encrypted "Encrypted"
        char_64 no_kk_hash "HMAC-SHA-256 (Domain: no_kk)"
        varchar_16 no_kk_masked "1471********0002"
        bigint head_of_household_person_id FK
    }
    kk_anggotas {
        bigint id PK
        bigint form_answer_id FK
        bigint kk_id FK
        bigint person_id FK
        varchar_255 nik "PLAINTEXT (173.188 baris - Target Enkripsi)"
    }
    form_answers {
        bigint id PK
        bigint form_id FK
        jsonb answers "PLAINTEXT no_kk & nik di JSONB"
        jsonb logs "2.134 baris mengandung NIK plaintext"
    }
    building_ownerships {
        bigint id PK
        bigint building_id FK
        bigint person_id FK
        text owner_nik "Encrypted"
        char_64 owner_nik_hash "HMAC-SHA-256"
    }
    opd_dataset_records {
        bigint id PK
        bigint dataset_id FK
        varchar_255 source_record_key "39.373 baris: nik:PLAINTEXT"
        text extracted_nik "Encrypted"
        char_64 extracted_nik_hash "HMAC-SHA-256"
        jsonb raw_payload "PLAINTEXT NIK di JSONB"
        jsonb mapped_payload "PLAINTEXT NIK di JSONB"
    }
    opd_person_matches {
        bigint id PK
        bigint person_id FK
        bigint record_id FK
        text matched_nik "Encrypted"
        char_64 matched_nik_hash "HMAC-SHA-256"
    }

    persons ||--o{ person_identifiers : has
    persons ||--o{ kk_anggotas : links
    persons ||--o{ building_ownerships : owns
    persons ||--o{ opd_person_matches : matched_to
    kks ||--o{ kk_anggotas : contains
    form_answers ||--o{ kk_anggotas : generates
    opd_dataset_records ||--o{ opd_person_matches : matches
```

---

## 3. Audit Detail Per Domain Penyimpanan

### A. Data KK & Warga (`kks`, `kk_anggotas`, `persons`, `person_identifiers`, `building_ownerships`, `temporary_niks`)
1. **Tabel `kks` (`database/migrations/06_surveyor/2025_11_17_214435_create_kks_table.php` & `07_population_hub/2026_11_21_000005`)**:
   - Kolom sensitif: `no_kk` (`varchar(255) NOT NULL`), `no_kk_encrypted` (`text`), `no_kk_hash` (`char(64)`), `no_kk_masked` (`varchar(16)`).
   - Constraint & Index:
     - `kks_no_kk_unique` pada `no_kk` (**harus digantikan** oleh `uq_kks_no_kk_hash` pada Phase 6).
     - `uq_kks_no_kk_hash`: `CREATE UNIQUE INDEX uq_kks_no_kk_hash ON kks (no_kk_hash) WHERE no_kk_hash IS NOT NULL AND deleted_at IS NULL`.
   - Relasi Kepala Keluarga: `kks.head_of_household_person_id` -> `persons.id`.
   - Celah Saat Ini: `Kk::applyEncryptedNoKk()` masih menulis `$this->no_kk = $clean;` dan `SyncKKFromSurveyAnswer` melakukan `DB::table('kks')->whereIn('no_kk', $noKks)`.

2. **Tabel `kk_anggotas`**:
   - Kolom sensitif: `nik` (`varchar(255) NULL`, terindeks B-Tree `kk_anggotas_nik_index`).
   - Relasi & Constraint:
     - `form_answer_id` -> `form_answers.id` (`cascadeOnDelete`).
     - `kk_id` -> `kks.id` (`cascadeOnDelete`).
     - `person_id` -> `persons.id` (`nullOnDelete`).
     - `building_id` -> `buildings.id` (`nullOnDelete`).
     - Unique index aktif: `uq_kk_anggotas_active_person_kk` pada `(person_id, kk_id) WHERE person_id IS NOT NULL AND is_current = true AND deleted_at IS NULL`.
   - Celah Saat Ini: 173.188 baris tersimpan plaintext 100%, tidak memiliki `nik_encrypted`, `nik_hash`, `nik_masked`, dan di-query langsung dengan `WHERE nik = ...`, `WHERE nik IN (...)`, dan `WHERE nik ILIKE '%...%'`.

3. **Tabel `persons` & `person_identifiers`**:
   - Kolom: `persons.primary_nik`, `primary_nik_hash`, `primary_nik_masked`; `person_identifiers.identifier_value`, `identifier_hash`, `identifier_masked`.
   - Unique Constraint:
     - `uq_persons_primary_nik_hash_active`: `(primary_nik_hash) WHERE primary_nik_hash IS NOT NULL AND is_nik_temporary = false AND deleted_at IS NULL AND identity_status = 'active'`.
     - `uq_pi_active_nik_hash`: `(identifier_type, identifier_hash) WHERE status = 'active' AND identifier_type = 'nik'`.
   - Catatan Celah: `PopulationSyncService::dispatchRealtimeOpdEnrichment()` (`app/Services/Population/PopulationSyncService.php:206`) memiliki bug query kolom `primary_nik_encrypted` yang sebenarnya bernama `primary_nik` di tabel `persons`.

4. **Tabel `temporary_niks`**:
   - Format `00` + `date('ym')` + 10 digit random (`varchar(16)` unique `temporary_niks_nik_unique`).
   - Meskipun sintetis, ia dicocokkan langsung dengan `kk_anggotas.nik` (`KkAnggota::handleTemporaryNik()`). Perlu penambahan `nik_hash` agar lookup konsisten setelah `kk_anggotas.nik` dikosongkan.

### B. Form Answers (`form_answers` & Compatibility/Materialized Views)
1. **Metadata Schema Dinamis (`form_fields` & `form_sections`)**:
   - Query `form_fields` di DB menunjukkan field terdefinisi eksplisit untuk Form ID 1 (`data-warga-pku`):
     - `field_key = 'no_kk'` (`input_name = 'Nomor Kartu Keluarga'`, section `Pendataan Kartu Keluarga`, `rules = 'required|digits_between:8,20'`).
     - `field_key = 'nik_kepemilikan_bangunan'` (`input_name = 'NIK Kepemilikan Bangunan'`, section `Informasi Bangunan`, `rules = 'nullable|digits:16'`).
   - Konstanta model: `FormAnswer::AUTHORITATIVE_KEYS = ['nik', 'no_kk']`.
2. **Seluruh Variasi Path JSONB pada `form_answers.answers`** (ditemukan dari `HouseholdSyncHandler`, `BuildingSyncHandler`, `SurveyHelper`, `KKController`, `MapDataController`, `DaftarSurveyExport`):
   - `pendataan_kartu_keluarga[*].no_kk`
   - `pendataan_kartu_keluarga[*].anggota_keluarga[*].nik`
   - `pendataan_kartu_keluarga[*].kendaraan_bermotor[*].nik_pemilik_kendaraan` / `nik_pemilik`
   - `kendaraan_bermotor[*].nik_pemilik_kendaraan` / `nik_pemilik`
   - `informasi_bangunan.nik_kepemilikan_bangunan`
   - `informasi_alamat.nik_responden`
   - `anggota_keluarga[*].nik` (struktur flat form lama)
   - Root `nik` dan `nik_kepemilikan_bangunan`
3. **Query JSONB & Full-Text Search Berbasis Plaintext**:
   - `Api\SurveyController`: `answers::text ILIKE '%"no_kk":"%...%'`, `answers::text ILIKE '%"nik":"%...%'`, `answers->'informasi_bangunan'->>'nik_kepemilikan_bangunan' LIKE ...`.
   - `Api\Maps\MapDataController`: `answers->'informasi_bangunan'->>'nik_kepemilikan_bangunan' ILIKE ...`, `answers->'informasi_alamat'->>'nik_responden' ILIKE ...`.
   - `ExportDaftarSurveyJob` & `TableMapWargaList`: `form_answers.answers::text ILIKE ?`.
   - `mv_dashboard_data_warga_pku_facts_warga`: memproyeksikan `(member.val ->> 'nik'::text) AS nik` langsung ke Materialized View (173.187 baris plaintext).
   - `survey_answers` (Compatibility VIEW): mengekspos `fa.answers` secara langsung.

### C. Integrasi Data OPD (`opd_dataset_records`, `opd_dataset_record_histories`, dll.)
1. **Identifikasi Field Semantik OPD (`opd_dataset_fields`)**:
   Tercatat 9 dataset aktif yang memiliki metadata field `is_nik_field = true`, `data_type = 'nik'`, `canonical_attribute = 'canonical.nik'` dengan variasi nama kolom sumber:
   - `bapenda_wajib_pajak_nop` (`nik` + nested `response_payload.data[*].wp_nik` / `nik`)
   - `disnaker_kartu_kuning_ak1` (`nik`)
   - `umkm_binaan_aktif` (`source_field_name = 'nik'`, `display_label = 'No.KTP'`)
   - `disperindag_pkl_pasar` (`nik`)
   - `dinas_pupr_pbg_sip_aman` (`display_label = 'NIK PEMOHON'`)
   - `dinas_koperasi_umkm_pelatihan_umkm` (`nik`)
   - `dinas_koperasi_umkm_penerima_pinjaman_subsidi_bunga` (`nik`)
   - `disperindag_data_pedagang_cfd` (`nik`)
   - `disperindag_data_pedagang_cnd` (`display_label = 'NIK KTP'`)
   - Variasi semantik lain di adapter & importer: `wp_nik`, `no_nik`, `nik_warga`, `nik_wp`, `nik_pemohon`, `no_ktp`, `nomor_ktp`, `nomor_induk_kependudukan`, `identity_card_number`.
2. **Kebocoran pada `opd_dataset_records` & `opd_dataset_record_histories`**:
   - Meskipun kolom `extracted_nik` terenkripsi, `DatasetSchemaService::resolveSourceRecordKey()` membentuk `source_record_key = 'nik:' . $extractedNik` (39.373 baris plaintext!).
   - Kedua kolom JSONB `raw_payload` dan `mapped_payload` di `opd_dataset_records` (41.815 baris) serta `opd_dataset_record_histories` (32.636 baris) menyimpan NIK plaintext secara utuh.
   - Compatibility VIEW `integrasi_data_opd` mengambil `COALESCE(r.mapped_payload->>'nik', r.extracted_nik_masked, '') AS nik`, sehingga seluruh consumer lama (`IntegrasiDataOpd`) otomatis menerima NIK plaintext.
3. **Kebocoran pada `integrasi_opd_search_index` & `opd_callback_events`**:
   - `integrasi_opd_search_index.nik` bertipe `varchar(16) NOT NULL` dengan unique index `uq_opd_search_entry (form_answer_id, nik, opd_id, filter_key, filter_value)`.
   - `opd_callback_events.nik` bertipe `varchar(16) NOT NULL` + `payload` `jsonb` menyimpan webhook mentah.

### D. Sumber Lainnya (API, Queue, Cache, Log, Filesystem, Backup)
- **Request & URL**: Route parameter atau query string `?nik=...`, `?no_kk=...`, `?q=...` pada `GET /api/kk`, `GET /api/survey`, `GET /api/maps/search`, `POST /api/kk/check-nik`, `POST /api/kk/check-building-ownership`.
- **Queue Payloads (`jobs` & Redis) & `failed_jobs`**: `HighSpeedChunkSyncJob`, `ChunkSyncOpdJob`, `SyncNikToOpdJob`, `RefreshOpdNikJob` menyimpan NIK plaintext di dalam properti serialisasi job.
- **Application Logs & Telescope**: `RefreshOpdNikJob::failed()` menulis NIK plaintext ke `laravel.log`. `SurveyLogHelper` menulis NIK & No. KK plaintext ke `form_answers.logs` & `form_answer_workflow_histories`. `TelescopeServiceProvider` tidak melakukan redaksi khusus untuk key `nik` / `no_kk` / `answers`.
- **Cache / Redis**: `koordinat_count_*` dan query cache filter tidak menyimpan NIK, tetapi respons API `/internal/map-data/coordinates` menghasilkan JSON `nik` dan `nik_list` secara masif.
- **Temporary Uploads & Exports**:
  - Upload Excel OPD & Livewire disimpan sementara di `storage/app/opd-imports` dan `storage/app/livewire-tmp`.
  - File ekspor Excel (`ExportDaftarSurveyJob`, `ExportUniversalAnalyticsTableJob`) ditulis ke `storage/app/public/exports/` (direktori publik!).
- **Database Dump & Backup**:
  - `backup_db_surveyor.dump` berada di root repositori dalam bentuk tidak terenkripsi.
  - `BackupService::executeDatabaseBackup()` menjalankan `pg_dump ... | gzip > ...` tanpa enkripsi arsip.
  - `config/backup.php` (`spatie/laravel-backup`) menyandarkan enkripsi pada `BACKUP_ARCHIVE_PASSWORD` opsional (`'encryption' => 'default'`).
