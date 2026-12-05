# 15. Dynamic Multi-OPD & Multi-Dataset Integration Architecture

> **Dokumen Koreksi & Spesifikasi Arsitektur Integrasi Lintas OPD**  
> **Prinsip Utama:** Ekosistem integrasi lintas OPD yang sepenuhnya dinamis — menambah OPD baru, mendaftarkan banyak dataset per OPD, mencampur channel API dan Excel, serta mengubah struktur kolom dataset **tanpa mengubah struktur tabel database inti dan tanpa menulis kode khusus per OPD**.

---

## 1. Pemisahan 3 Konsep Inti (OPD vs Dataset vs Integration Channel)

Pada implementasi SIDAK saat ini, tabel `opd_data_sources` menggabungkan **Organisasi (OPD)**, **Dataset**, dan **Metode Integrasi (API/EXCEL)** menjadi satu baris. Akibatnya, satu OPD tidak dapat memiliki beberapa dataset dengan metode integrasi berbeda tanpa membuat baris OPD duplikat (terbukti di `TableImportOpdExcel::saveNewOpd()` yang membuat dummy `endpoint_url` saat import Excel).

Arsitektur baru memisahkan ketiganya secara tegas:

| Konsep | Tabel | Tanggung Jawab | Contoh |
|---|---|---|---|
| **OPD (Data Provider)** | `opds` | Identitas instansi/organisasi penyedia data | `bapenda` (Bapenda), `dinsos` (Dinas Sosial), `pdam` (PDAM), `dinkes` (Dinas Kesehatan), `disdukcapil` |
| **Dataset** | `opd_datasets` | Kumpulan data spesifik milik satu OPD yang dikelola secara independen (metadata, kebijakan histori, retensi, sensitivitas, ada/tidaknya NIK) | Di bawah `bapenda`: `bapenda_objek_pbb`, `bapenda_wajib_pajak`, `bapenda_tunggakan_pbb`, `bapenda_pembayaran_pbb`, `bapenda_riwayat_pbb` |
| **Integration Channel** | `opd_dataset_connections` | Konfigurasi mekanisme ingestion (API, Excel, atau Webhook/Callback) per dataset | Dataset A milik Bapenda memakai `api` (Bearer + Pagination); Dataset B milik Bapenda memakai `excel` (Multi-sheet Wizard) |

---

## 2. Dataset Registry & Dynamic Schema Versioning

### 2.1 Dataset Registry (`opd_datasets`)
Menyimpan seluruh metadata tata kelola per dataset:
- Relasi ke `opds.id` (`opd_id`) dan opsional `legacy_opd_data_source_id` (kompatibilitas migrasi).
- Identitas: `code` (unik), `name`, `description`, `category`, `is_active`.
- Channel & jadwal: `integration_channel` (`api`, `excel`, `hybrid`, `callback`), `last_synced_at`.
- Identitas & pencocokan: `has_nik_attribute` (`true`/`false` — **dataset tanpa NIK didukung penuh!**), `record_identity_strategy` (`source_record_key`, `nik`, `composite_key`, `row_hash`), `record_identity_fields` (JSONB).
- Kebijakan data: `history_policy` (`version_on_change`, `append_only`, `overwrite_latest`), `retention_days`, `sensitivity_level` (`public`, `internal`, `confidential`, `restricted_pii`).
- Versi aktif: `active_schema_version_id` → `opd_dataset_schemas.id`.

### 2.2 Dynamic Schema Registry & Versioning (`opd_dataset_schemas` + `opd_dataset_fields`)
Setiap dataset dapat memiliki struktur kolom yang sama sekali berbeda dan dapat berevolusi (misal dari 10 kolom menjadi 15 kolom):
- **`opd_dataset_schemas`**: menyimpan versi skema (`version = 1, 2, 3, ...`), `status` (`draft`, `active`, `deprecated`), `schema_hash`, `change_summary`, `compatibility_mode` (`backward_compatible` vs `breaking`), `activated_at`.
- **`opd_dataset_fields`**: mendefinisikan setiap atribut pada versi skema tersebut:
  - `source_field_name` (nama header Excel atau JSON dot-path API)
  - `field_key` (nama atribut internal dataset) & `display_label`
  - `data_type` (`string`, `integer`, `decimal`, `boolean`, `date`, `datetime`, `json`, `nik`, `nop`, `phone`) & `date_format`
  - `is_nullable`, `is_required`, `is_identity_key`, `is_nik_field`, `is_matchable`, `is_searchable_facet`
  - `canonical_attribute` (opsional, misal `canonical.nik`, `canonical.nop`, `canonical.phone`, `NULL` bila atribut spesifik dataset)
  - `validation_rules` (JSONB) & `transform_rules` (JSONB, misal trim, uppercase, strip non-digits)

**Perlindungan Data Historis saat Schema Berubah:**
Setiap record pada `opd_dataset_records` dan `opd_dataset_record_histories` menyimpan `schema_id` yang berlaku **saat data tersebut di-ingest**. Perubahan ke `schema v2` (misal tambah 5 kolom baru) **tidak pernah merusak atau mengubah interpretasi data `v1`** secara diam-diam. Administrator dapat memilih untuk membiarkan data lama pada `v1` atau menjalankan **Reprocessing Batch** terkontrol dari `raw_payload` ke `v2`.

---

## 3. Evaluasi Strategi Penyimpanan (Hybrid Relational + JSONB vs EAV vs Fixed Tables)

| Pendekatan | Kelebihan | Kekurangan | Keputusan |
|---|---|---|---|
| **Fixed Table per OPD** (`opd_pbb_objects`, dll.) | Query SQL langsung sangat cepat | Setiap OPD/dataset baru atau perubahan kolom butuh migrasi DDL & deploy kode baru — **tidak skalabel** | **DITOLAK** sebagai mekanisme utama |
| **Pure EAV** (`record_id, key, value`) | Fleksibel tanpa DDL | Join meledak (100 atribut = 100 baris/record), tipe data kacau, performa agregasi buruk | **DITOLAK** |
| **Hybrid Relational Metadata + JSONB Raw/Mapped + Selective Facet Index (DIREKOMENDASIKAN)** | Zero DDL untuk OPD/dataset/kolom baru; `raw_payload` utuh untuk audit & reprocessing; `mapped_payload` terindeks PostgreSQL GIN; atribut filter peta/pencarian utama diindeks ke `integrasi_opd_search_index` | Query analitik kompleks lintas puluhan juta baris JSONB perlu GIN index / materialized projection opsional | **DIPILIH** |

---

## 4. API Integration Engine (Configurable & Multi-Pattern)

Mengembangkan fondasi `GenericJsonOpdAdapter` dan `OpdIntegrationService` agar tidak lagi terbatas pada 1 pola API per-NIK:

- **Konfigurasi di `opd_dataset_connections`:** `base_url`, `endpoint_path`, `http_method`, `auth_type` (`NONE`, `BEARER`, `API_KEY`, `BASIC`, `OAUTH2_CLIENT`), `auth_credentials` (**wajib terenkripsi via `Crypt::encryptString` & `$hidden`**), `custom_headers`, `query_params_template`, `request_body_template`, `response_data_path` (JSONPath/dot-notation untuk nested JSON), `exist_condition`, `rate_limit_per_minute`, `timeout_seconds`, `retry_limit`, `retry_backoff_seconds`, `schedule_cron`.
- **Pola Pengambilan Data (`fetch_mode`):**
  1. `by_nik` — query per NIK (seperti `bapenda-nop` saat ini), menerima 1 record atau array multi-record per NIK.
  2. `paginated_list` — menarik daftar record dengan konfigurasi pagination (`page`/`per_page`, `cursor`, atau `offset`/`limit`).
  3. `full_pull` — menarik seluruh dataset sekaligus dalam satu/beberapa halaman.
  4. `incremental_pull` — menarik perubahan sejak `last_synced_at` menggunakan parameter timestamp/watermark.
- **Ketahanan Kegagalan:** Circuit Breaker per connection, exponential backoff retry, pencatatan di `opd_ingestion_batches`, dan **pelestarian data lama** (HTTP 5xx/timeout tidak pernah menghapus record eksisting).

---

## 5. Excel Import Engine (Evolusi `TableImportOpdExcel` & `OpdDynamicImportService`)

Project SIDAK sudah memiliki pondasi Wizard 4-langkah pada `TableImportOpdExcel` & `OpdDynamicImportService`. Arsitektur baru mengembangkannya menjadi **Multi-Dataset Excel Import Engine**:

1. **Upload & Pemilihan Dataset:** Pilih `OPD` → pilih `Dataset` (atau buat dataset baru dari registry) → pilih `Schema Version`.
2. **Deteksi Multi-Sheet & Header:** Deteksi seluruh daftar sheet dalam workbook (bukan hanya `getActiveSheet()`), pilih sheet target, deteksi baris header otomatis (baris 1–20), dan tampilkan preview sampel.
3. **Dynamic Column Mapping:** Petakan kolom Excel ke `opd_dataset_fields` (otomatis cocokkan dengan schema aktif; kolom baru dapat didaftarkan langsung sebagai draft `schema v(n+1)`). **Kolom NIK bersifat opsional** apabila `opd_datasets.has_nik_attribute = false`!
4. **Validasi & Deteksi Duplikasi (Preview Diff):** Validasi tipe data, format tanggal, field wajib, format NIK (jika ada), deteksi duplikasi intra-file dan terhadap `opd_dataset_records` eksisting (`new`, `updated`, `unchanged`, `invalid`).
5. **Background Processing (Scheduler Task V.1.0):** File besar (>1.000 baris atau hingga puluhan MB) diproses secara chunked/streaming di latar belakang via `TrackedJob` (`ProcessOpdExcelImportJob`), menampilkan progress bar `<x-custom.job-progress-overlay />`, menyimpan `opd_ingestion_batches` (file hash SHA-256 untuk deteksi upload file berulang), menghasilkan laporan error per baris yang bisa diunduh & di-retry!

---

## 6. Raw Data Storage, Versioning & Data Provenance

- **Setiap record yang masuk (API maupun Excel) masuk ke pipeline & tabel yang sama:** `opd_ingestion_batches` → `opd_dataset_records` → `opd_dataset_record_histories`.
- **`raw_payload` (JSONB) TIDAK PERNAH DIHAPUS** setelah mapping selesai, sehingga mendukung audit penuh, debugging, rekonsiliasi, dan reprocessing jika mapping berubah.
- **Klasifikasi Status Record saat Ingestion:**
  - `created` (Data baru) → insert `opd_dataset_records` + `opd_dataset_record_histories` (`version_no = 1`).
  - `unchanged` (Data sama, `payload_hash` identik) → update `last_synced_at` & `latest_batch_id` saja (tidak menambah bloat histori).
  - `updated` (Data berubah, `payload_hash` berbeda) → update `opd_dataset_records` + append versi baru ke `opd_dataset_record_histories` dengan `diff_summary` (sesuai `history_policy`).
  - `not_found` (404 dari API) → tandai status / log di batch tanpa menghapus bukti historis.
  - `invalid` (Gagal validasi schema) → simpan di batch error log / record berstatus `invalid` agar dapat diperbaiki & di-retry.
  - `deprecated` / `superseded` → record sudah tidak berlaku lagi di sumber OPD.

---

## 7. NIK Matching Engine & Canonical Data Model

### 7.1 Mekanisme Matching (`opd_person_matches`)
- Hanya berjalan untuk dataset dengan `has_nik_attribute = true`. Dataset tanpa NIK langsung berstatus `match_status = 'not_applicable'` dan tetap dapat disimpan & dieksplorasi penuh.
- **Aturan Pencocokan:**
  1. **Exact NIK Match:** Cocokkan `extracted_nik` terhadap `persons.primary_nik` (`active`).
  2. **Historical Identifier Match:** Jika tidak ketemu, cek `person_identifiers` (`identifier_type IN ('nik', 'temporary_nik')`) untuk menangkap NIK yang pernah dikoreksi/di-upgrade.
  3. **Dilarang mencocokkan berdasarkan nama saja!** Pencocokan atribut alternatif (misal nama + tgl lahir + alamat) hanya boleh menghasilkan kandidat berstatus `needs_review` yang wajib diverifikasi manual oleh admin.
- **Penanganan Status:**
  - `matched`: tepat 1 `person_id` ditemukan → tautkan di `opd_person_matches`.
  - `unmatched`: NIK valid 16 digit belum ada di `persons` → catat sebagai `unmatched` (atau buat stub `persons` dengan `is_surveyed = false` sesuai kebijakan dataset), otomatis di-re-match ketika penduduk tersebut terdata survei!
  - `ambiguous` / `conflict`: ditemukan >1 kandidat atau perbedaan atribut identitas kritis (misal `gender`/`birth_date` bertolak belakang) → simpan `candidate_person_ids` di `opd_person_matches` & buat tiket di `person_data_conflicts`, **tanpa merusak relasi `persons` eksisting**.

### 7.2 Canonical Data Model (Semantik yang Ketat)
- **Masuk ke Canonical Attribute:** Hanya atribut yang semantiknya benar-benar identik lintas dataset — misal `nik`, `NIK`, `no_ktp`, `nomor_identitas` → `canonical.nik`; `nop`, `nomor_objek_pajak` → `canonical.nop`; `no_hp`, `telepon`, `whatsapp` → `canonical.phone`.
- **TIDAK digabung paksa secara semantik:** `nama_wp` (Wajib Pajak PBB bisa pemilik rumah yang tidak tinggal di situ), `nama_pelanggan` (PDAM bisa atas nama pemilik lama), dan `nama_penerima` (penerima bansos) tetap dipertahankan sebagai atribut spesifik dataset di `mapped_payload` dan **tidak otomatis menimpa `persons.full_name`**.

---

## 8. ERD Modul Dynamic Multi-OPD & Multi-Dataset Integration

```mermaid
erDiagram
    opds ||--o{ opd_datasets : "provides"
    opd_datasets ||--o{ opd_dataset_connections : "ingested_via"
    opd_datasets ||--o{ opd_dataset_schemas : "versioned_by"
    opd_dataset_schemas ||--o{ opd_dataset_fields : "defines"
    opd_datasets ||--o{ opd_ingestion_batches : "receives"
    opd_dataset_schemas ||--o{ opd_ingestion_batches : "validated_with"
    opd_datasets ||--o{ opd_dataset_records : "stores"
    opd_dataset_schemas ||--o{ opd_dataset_records : "mapped_with"
    opd_ingestion_batches ||--o{ opd_dataset_records : "latest_from"
    opd_dataset_records ||--o{ opd_dataset_record_histories : "version_history"
    opd_ingestion_batches ||--o{ opd_dataset_record_histories : "captured_in"
    opd_dataset_records ||--o{ opd_person_matches : "matched_to"
    persons |o--o{ opd_person_matches : "linked_records"
    opd_datasets ||--o{ integrasi_opd_search_index : "facets_for_gis"
    opd_dataset_records |o--o{ integrasi_opd_search_index : "indexed_from"

    opds {
        bigint id PK
        varchar code UK
        varchar name
        varchar short_name
        boolean is_active
    }

    opd_datasets {
        bigint id PK
        bigint opd_id FK
        int legacy_opd_data_source_id FK
        varchar code UK
        varchar name
        varchar category
        varchar integration_channel
        boolean has_nik_attribute
        varchar record_identity_strategy
        varchar history_policy
        varchar sensitivity_level
        bigint active_schema_version_id FK
        boolean is_active
    }

    opd_dataset_connections {
        bigint id PK
        bigint dataset_id FK
        varchar channel_type
        varchar base_url
        varchar endpoint_path
        varchar http_method
        varchar auth_type
        text auth_credentials "encrypted"
        varchar fetch_mode
        jsonb pagination_config
        varchar response_data_path
        varchar schedule_cron
        boolean is_active
    }

    opd_dataset_schemas {
        bigint id PK
        bigint dataset_id FK
        int version
        varchar status
        char schema_hash
        varchar compatibility_mode
        timestamp activated_at
    }

    opd_dataset_fields {
        bigint id PK
        bigint schema_id FK
        varchar source_field_name
        varchar field_key
        varchar data_type
        boolean is_required
        boolean is_identity_key
        boolean is_nik_field
        boolean is_searchable_facet
        varchar canonical_attribute
    }

    opd_ingestion_batches {
        bigint id PK
        uuid batch_uuid UK
        bigint dataset_id FK
        bigint schema_id FK
        varchar channel_type
        varchar trigger_type
        varchar status
        varchar source_file_hash
        int total_rows
        int new_count
        int updated_count
        int invalid_count
    }

    opd_dataset_records {
        bigint id PK
        bigint dataset_id FK
        bigint schema_id FK
        bigint latest_batch_id FK
        varchar source_record_key
        varchar extracted_nik
        jsonb raw_payload
        jsonb mapped_payload
        char payload_hash
        varchar record_status
        varchar match_status
        timestamp observed_at
    }

    opd_dataset_record_histories {
        bigint id PK
        bigint record_id FK
        bigint dataset_id FK
        bigint schema_id FK
        bigint batch_id FK
        int version_no
        varchar change_type
        char payload_hash
        jsonb raw_payload
        jsonb mapped_payload
        jsonb diff_summary
    }

    opd_person_matches {
        bigint id PK
        bigint person_id FK
        bigint record_id FK
        bigint dataset_id FK
        varchar matched_nik
        varchar match_method
        varchar match_status
        numeric confidence_score
        jsonb candidate_person_ids
        boolean is_active
    }
```

---

## 9. Spesifikasi Administration & User Interface (Dynamic, Zero Hardcoding)

Seluruh halaman admin wajib mengikuti standar UI SIDAK (reusable table components, scrollable tabs, Dual-Theme Dark/Light Mode, dan `<x-custom.job-progress-overlay />`):

| Modul UI | Fitur Utama | Evolusi dari Komponen Eksisting |
|---|---|---|
| **A. OPD Management** | Daftar instansi OPD, detail OPD, ringkasan jumlah dataset & status kesehatan koneksi | Evolusi `OpdList` & `OpdDashboard` |
| **B. Dataset Management** | CRUD Dataset, tab **Schema Definition**, konfigurasi field dinamis (`data_type`, `is_nik_field`, `canonical_attribute`, `is_searchable_facet`), riwayat versi schema (`v1, v2...`), & tombol Reprocess | Baru (`DatasetManager`, `DatasetSchemaEditor`) |
| **C. Integration Management** | Konfigurasi channel API (URL, Auth terenkripsi, Pagination, Response Path, Test Connection Live) & konfigurasi Excel (Sheet, Duplicate Policy) serta Jadwal Cron | Evolusi konfigurasi API pada `OpdList` |
| **D. Data Import Center** | Wizard multi-sheet Excel (Upload → Pilih OPD & Dataset → Sheet & Header → Mapping dinamis ke Schema → Preview Valid/Invalid/Diff → Background Import Progress → History & Retry Error) | Evolusi `TableImportOpdExcel` |
| **E. Synchronization Center** | Trigger manual API sync, monitor scheduled sync, riwayat `opd_ingestion_batches` (`OpdSyncRunsList`), log webhook (`OpdCallbackLogsList`), dan retry failed jobs | Evolusi `OpdSyncRunsList` & `OpdCallbackLogsList` |
| **F. Dataset Explorer** | Penjelajah data generik untuk **semua dataset** tanpa hardcode OPD: kolom tabel dirender dinamis dari `opd_dataset_fields`, filter atribut dinamis, cari NIK (jika `has_nik_attribute = true`), modal detail **Raw JSON vs Mapped Fields vs Riwayat Versi vs Relasi `persons`** | Evolusi `TableOpdDataRecap` |
| **G. Data Matching Center** | Tab `Matched`, `Unmatched`, `Ambiguous`, `Needs Review`, & `Conflicts`; admin dapat memverifikasi manual kandidat penduduk atau memicu re-matching pasca koreksi NIK | Evolusi `OpdNikInspector` |

---

## 10. Verifikasi 10 Skenario Uji Arsitektur

| # | Skenario | Bagaimana Arsitektur Menanganinya |
|---|---|---|
| 1 | **5 dataset berbeda dalam 1 OPD (Bapenda)** | 1 baris di `opds` (`bapenda`) memiliki 5 baris di `opd_datasets`, masing-masing dengan `opd_dataset_schemas` dan `opd_dataset_records` independen. |
| 2 | **2 metode integrasi dalam 1 OPD** | Dataset A memiliki `opd_dataset_connections (channel_type='api')`, Dataset B memiliki `opd_dataset_connections (channel_type='excel')`; keduanya bermuara ke `opd_ingestion_batches` & `opd_dataset_records`. |
| 3 | **Admin menambah dataset baru** | Cukup insert via UI ke `opd_datasets` + `opd_dataset_schemas` + `opd_dataset_fields` — **0 tabel baru, 0 perubahan source code**. |
| 4 | **Perubahan schema (10 → 15 kolom)** | Buat `opd_dataset_schemas (version=2)` dengan 15 `opd_dataset_fields`; record lama tetap terikat `schema_id = v1` dan tetap terbaca utuh tanpa rusak. |
| 5 | **1 penduduk di 8 dataset dari 5 OPD** | 1 baris di `persons` tertaut ke 8+ baris di `opd_person_matches` → `opd_dataset_records` lintas 5 `opds`, tanpa menggandakan `persons` dan tanpa menambah kolom di `persons`. |
| 6 | **Dataset tanpa NIK** | Set `opd_datasets.has_nik_attribute = false`; `extracted_nik = NULL`, `match_status = 'not_applicable'`; tidak masuk `opd_person_matches`, tetapi 100% dapat disimpan & dieksplorasi di Dataset Explorer. |
| 7 | **Import file Excel yang sama 2x** | `opd_ingestion_batches.source_file_hash` mendeteksi file duplikat sejak preview; pada level baris, `UNIQUE(dataset_id, source_record_key)` + `payload_hash` menandai `unchanged` (skip tanpa duplikasi). |
| 8 | **OPD mengirim ulang record dengan nilai berubah** | `payload_hash` berbeda terdeteksi → update `opd_dataset_records` & append versi baru ke `opd_dataset_record_histories` lengkap dengan `diff_summary` dan `batch_id`. |
| 9 | **API gagal / timeout** | Circuit Breaker + retry exponential backoff; `opd_ingestion_batches.status = 'failed'`; **record eksisting di `opd_dataset_records` tetap utuh tidak terhapus**. |
| 10 | **Data ambigu / konflik identitas** | `opd_person_matches` diset `match_status = 'ambiguous'` dengan `candidate_person_ids` dan tiket dibuat di `person_data_conflicts`; relasi `persons` eksisting tidak dirusak hingga diverifikasi manual. |
