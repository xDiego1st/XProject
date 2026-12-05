# 04 — Desain Basis Data & Model Data (*Data Model & Database Design*)

> **Dokumen:** 04-data-model.md  
> **DBMS Target:** PostgreSQL 16+ (`pgsql`)  
> **Prinsip Utama:** Pemisahan ketat metadata & staging import dari tabel bisnis inti, nol penyimpanan file mentah ke kolom JSON database, indexing penuh untuk paginasi jutaan/puluhan ribu baris pratinjau, dan lifecycle pembersihan otomatis.

---

## 1. Evaluasi Kebutuhan Tabel & Keputusan Konsolidasi

Pada prompt perancangan (Bagian 12), terdapat 10 kandidat entitas tabel (`import_jobs`, `import_files`, `import_sheets`, `import_mappings`, `import_mapping_profiles`, `import_mapping_profile_versions`, `import_validation_results`, `import_row_errors`, `import_execution_logs`, `import_entity_configs`). Setelah mengaudit pola tabel eksisting SIDAK (`opd_ingestion_batches`, `map_block_import_batches` + `map_block_import_items`, dan `scheduled_task_logs`), keputusan desain PostgreSQL menetapkan **6 tabel inti terpadu** untuk efisiensi storage, atomisitas query, dan kemudahan *reprocessing*:

| Kandidat Tabel | Keputusan Desain | Alasan Arsitektural |
|---|---|---|
| `import_jobs` | **Dipertahankan (Tabel Inti #1)** | Menyimpan metadata sesi import, aktor, scope, target entity, strategi, `schema_fingerprint`, `idempotency_key`, statistik agregat, dan referensi job induk (*reprocessing*). |
| `import_files` | **Dipertahankan (Tabel Inti #2)** | Menyimpan metadata berkas fisik di private disk (`storage_path`, `sha256`, `mime_type`, `size_bytes`), daftar seluruh sheet beserta dimensinya dalam JSONB `sheets_metadata`, dan sheet terpilih. |
| `import_sheets` | *Dikonsolidasikan ke `import_files.sheets_metadata` & `import_staging_rows.sheet_name`* | Satu file Excel umumnya hanya memiliki 1–10 sheet; menyimpan metadata sheet di `import_files` + asal `(import_file_id, sheet_name, source_row_number)` di `import_staging_rows` menghindari join tambahan saat pembacaan jutaan baris. |
| `import_mappings` | **Dipertahankan (Tabel Inti #3)** | Menyimpan snapshot konfigurasi pemetaan kolom yang benar-benar dipakai pada `import_job` tertentu (`column_letter`, `source_header`, `target_field_key`, `confidence`, `transform_overrides`), penting untuk audit & pembelajaran histori mapping. |
| `import_mapping_profiles` | **Dipertahankan (Tabel Inti #4)** | Menyimpan definisi profil mapping reusable per `entity_type` (e.g., *Format Petugas Kecamatan*, *Format Master Wilayah*), pemilik, dan `scope_key`. |
| `import_mapping_profile_versions` | **Dipertahankan (Tabel Inti #5)** | Menyimpan versi profil beserta `header_signature` & `schema_fingerprint` agar profil lama dapat ditandai `incompatible` secara aman saat skema adapter berubah. |
| `import_staging_rows` | **Menggantikan `import_validation_results` + `import_row_errors` (Tabel Inti #6)** | Menggabungkan nilai mentah (`raw_values`), nilai normalisasi (`normalized_values`), ID relasi terpecahkan (`resolved_relations`), status validasi/duplikasi (`validation_status`), error terstruktur per kolom (`validation_errors`), diff perubahan (`diff_payload`), dan status eksekusi (`execution_status`) ke dalam **satu tabel staging terpartisi/terindeks**. Menghindari 3x penulisan row dan menjaga performa paginasi Step 5 ($O(\log N)$). |
| `import_execution_logs` | *Memakai `scheduled_task_logs` + `import_jobs.execution_summary` + `import_staging_rows.execution_error`* | SIDAK sudah memiliki **Scheduler Monitor** berbasis `scheduled_task_logs` serta `user_activity_logs`; memusatkan log batch ke `scheduled_task_logs` dan hasil per baris ke `import_staging_rows` menghindari duplikasi dashboard log. |
| `import_entity_configs` | *Didefinisikan di Kode PHP (`ImportAdapterRegistry` + `FieldSchemaRegistry`)* | Sesuai prinsip keamanan Zero-Trust, daftar entitas yang boleh diimpor dan field whitelist-nya **tidak boleh** bersumber dari tabel DB yang bisa dimodifikasi sembarangan; konfigurasi kode versi terkontrol menjamin `schema_fingerprint` yang deterministik. |

---

## 2. Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    users ||--o{ import_jobs : "created_by"
    users ||--o{ import_mapping_profiles : "owner_id"
    import_jobs ||--o{ import_jobs : "parent_job_id (reprocess)"
    import_jobs ||--o{ import_files : "has many files"
    import_jobs ||--o{ import_mappings : "has column mappings"
    import_jobs ||--o{ import_staging_rows : "has staging rows"
    import_files ||--o{ import_staging_rows : "source file provenance"
    import_mapping_profiles ||--o{ import_mapping_profile_versions : "has versions"
    import_mapping_profiles ||--o{ import_jobs : "optional profile used"

    import_jobs {
        bigint id PK
        uuid job_uuid UK
        varchar entity_type
        varchar schema_fingerprint
        bigint actor_id FK
        varchar scope_key
        varchar status
        varchar strategy
        varchar idempotency_key
        jsonb summary_stats
        timestamp expires_at
    }

    import_files {
        bigint id PK
        bigint import_job_id FK
        varchar original_name
        varchar storage_disk
        varchar storage_path
        char file_sha256
        bigint size_bytes
        jsonb sheets_metadata
        smallint header_row
    }

    import_mappings {
        bigint id PK
        bigint import_job_id FK
        varchar column_letter
        varchar source_header
        varchar action
        varchar target_field_key
        smallint confidence_score
        varchar confidence_tier
        varchar match_reason
    }

    import_mapping_profiles {
        bigint id PK
        varchar entity_type
        varchar name
        varchar visibility_scope
        bigint owner_id FK
        varchar scope_key
        bigint active_version_id
        timestamp last_used_at
    }

    import_mapping_profile_versions {
        bigint id PK
        bigint profile_id FK
        integer version_number
        varchar schema_fingerprint
        smallint header_row
        jsonb header_signature
        jsonb column_mappings
        boolean is_compatible
    }

    import_staging_rows {
        bigint id PK
        bigint import_job_id FK
        bigint import_file_id FK
        varchar sheet_name
        integer source_row_number
        varchar row_action
        varchar validation_status
        varchar execution_status
        varchar dedup_key_hash
        jsonb raw_values
        jsonb normalized_values
        jsonb validation_errors
        jsonb diff_payload
    }
```

---

## 3. Spesifikasi Skema Tabel PostgreSQL Lengkap

### 3.1. Tabel `import_jobs`

Menyimpan status siklus hidup lengkap satu sesi import (baik yang selesai, gagal, draft, dry-run, maupun job hasil reprocessing).

| Kolom | Tipe PostgreSQL | Nullable | Default | Keterangan & Constraint |
|---|---|---|---|---|
| `id` | `BIGSERIAL` | NO | auto | Primary Key. |
| `job_uuid` | `UUID` | NO | - | Unique identifier publik untuk URL, queue token, & tracking. (`UNIQUE`) |
| `parent_job_id` | `BIGINT` | YES | `NULL` | FK ke `import_jobs.id` (`ON DELETE SET NULL`) jika job ini adalah hasil *"Impor Ulang Baris Gagal"*. |
| `entity_type` | `VARCHAR(64)` | NO | - | Key adapter terdaftar di `ImportAdapterRegistry` (e.g. `'petugas'`, `'master_wilayah'`). |
| `schema_fingerprint` | `CHAR(64)` | NO | - | SHA-256 struktur `FieldSchemaRegistry` saat job dibuat/dipreview. |
| `actor_id` | `BIGINT` | YES | `NULL` | FK ke `users.id` (`ON DELETE SET NULL`). |
| `actor_scope_key` | `VARCHAR(64)` | NO | `'global'` | Penanda isolasi tenant/wilayah (e.g. `'global'`, `'kec:590'`, `'kel:71755'`, `'opd:3'`). |
| `mapping_profile_id` | `BIGINT` | YES | `NULL` | FK ke `import_mapping_profiles.id` (`ON DELETE SET NULL`). |
| `mapping_profile_version_id` | `BIGINT` | YES | `NULL` | FK ke `import_mapping_profile_versions.id` (`ON DELETE SET NULL`). |
| `status` | `VARCHAR(32)` | NO | `'uploaded'` | `uploaded`, `configured`, `mapped`, `reconciling`, `validating`, `ready`, `queued`, `executing`, `paused_slice`, `completed`, `completed_with_errors`, `failed`, `cancelled`. |
| `strategy` | `VARCHAR(32)` | NO | `'upsert'` | `insert_only`, `update_only`, `upsert`, `skip_duplicate`, `reject_duplicate`, `selective_merge`. |
| `is_dry_run` | `BOOLEAN` | NO | `false` | `true` jika eksekusi terakhir hanya simulasi tanpa menulis DB produksi. |
| `strict_atomic` | `BOOLEAN` | NO | `false` | `true` jika pengguna memilih abort seluruh batch bila 1 baris gagal (untuk file $\le 1.000$ baris). |
| `idempotency_key` | `CHAR(64)` | YES | `NULL` | SHA-256 `(actor_id + entity_type + actor_scope_key + sorted_file_hashes + mapping_hash)`. |
| `queue_token` | `UUID` | YES | `NULL` | Token `JobProgress` Scheduler Task V.1.0. |
| `region_overrides` | `JSONB` | NO | `'{}'` | Peta koreksi massal wilayah `{"kec_norm|kel_norm": {"kecamatan_id": X, "kelurahan_id": Y, "actor_id": Z, "at": "..."}}`. |
| `options` | `JSONB` | NO | `'{}'` | Opsi spesifik adapter (e.g. `ignore_hidden_rows`, `allow_create_kelurahan`, `rt_aggregation_mode`). |
| `summary_stats` | `JSONB` | NO | `'{}'` | `{total_rows, valid, warning, error, duplicate_file, duplicate_db, conflict, new_count, update_count, identical_count, inserted, updated, skipped, failed}`. |
| `error_report_path` | `VARCHAR(500)` | YES | `NULL` | Path file `.xlsx` laporan baris gagal di private storage. |
| `error_message` | `TEXT` | YES | `NULL` | Pesan kegagalan fatal level job (jika ada). |
| `started_at` | `TIMESTAMP(0)` | YES | `NULL` | Waktu mulai eksekusi background. |
| `completed_at` | `TIMESTAMP(0)` | YES | `NULL` | Waktu selesai seluruh eksekusi. |
| `duration_ms` | `INTEGER` | YES | `NULL` | Durasi total eksekusi dalam milidetik. |
| `expires_at` | `TIMESTAMP(0)` | YES | `NULL` | Batas retensi staging & berkas temp untuk auto-cleanup. |
| `created_at` / `updated_at` | `TIMESTAMP(0)` | YES | `NULL` | Timestamp standar Laravel. |

**Indeks `import_jobs`:**
- `UNIQUE (job_uuid)`
- `INDEX idx_import_jobs_entity_actor_status (entity_type, actor_id, status, created_at DESC)`
- `INDEX idx_import_jobs_scope_created (actor_scope_key, created_at DESC)`
- `INDEX idx_import_jobs_idempotency (idempotency_key, status)`
- `INDEX idx_import_jobs_expires_at (expires_at)` *(partial index `WHERE expires_at IS NOT NULL`)*

---

### 3.2. Tabel `import_files`

Menyimpan metadata file spreadsheet fisik yang diunggah pada suatu `import_job` (mendukung multi-file upload).

| Kolom | Tipe PostgreSQL | Nullable | Default | Keterangan & Constraint |
|---|---|---|---|---|
| `id` | `BIGSERIAL` | NO | auto | Primary Key. |
| `import_job_id` | `BIGINT` | NO | - | FK ke `import_jobs.id` (`ON DELETE CASCADE`). |
| `file_order` | `SMALLINT` | NO | `1` | Urutan file dalam satu sesi multi-file. |
| `original_name` | `VARCHAR(255)` | NO | - | Nama file asli yang telah disanitasi. |
| `extension` | `VARCHAR(16)` | NO | - | `xlsx`, `xlsm`, `xls`, `csv`. |
| `mime_type` | `VARCHAR(128)` | NO | - | Hasil deteksi server-side `finfo_file` (bukan header browser). |
| `storage_disk` | `VARCHAR(32)` | NO | `'local'` | Disk penyimpanan (wajib private disk, e.g. `local`). |
| `storage_path` | `VARCHAR(500)` | NO | - | Path relatif di bawah `storage/app/private/imports/{entity}/{job_uuid}/...`. |
| `file_sha256` | `CHAR(64)` | NO | - | Checksum SHA-256 berkas fisik. |
| `size_bytes` | `BIGINT` | NO | `0` | Ukuran file dalam byte. |
| `sheets_metadata` | `JSONB` | NO | `'[]'` | `[{"name": "Sheet1", "highest_row": 1500, "highest_col": "J", "total_rows": 1496, "selected": true, "detected_header_row": 4, "header_confidence": 94}]`. |
| `active_sheet` | `VARCHAR(128)` | YES | `NULL` | Nama worksheet acuan yang sedang aktif dikonfigurasi. |
| `header_row` | `SMALLINT` | NO | `1` | Nomor baris header (1-based) yang terdeteksi atau ditetapkan user. |
| `header_confidence` | `SMALLINT` | NO | `0` | Skor keyakinan deteksi baris header (0–100). |
| `column_profiles` | `JSONB` | NO | `'{}'` | Profil sampel tiap kolom (`null_pct`, `unique_pct`, `inferred_type`, `leading_zero_detected`, `samples`). |
| `deleted_from_disk_at` | `TIMESTAMP(0)` | YES | `NULL` | Diisi ketika file sementara fisik dihapus oleh cleanup job. |
| `created_at` / `updated_at` | `TIMESTAMP(0)` | YES | `NULL` | Timestamp standar. |

**Indeks `import_files`:**
- `INDEX idx_import_files_job_order (import_job_id, file_order)`
- `INDEX idx_import_files_sha256 (file_sha256)`

---

### 3.3. Tabel `import_mappings`

Menyimpan hasil pemetaan kolom per `import_job` (termasuk skor keyakinan, alasan rekomendasi, serta apakah pengguna melakukan override manual).

| Kolom | Tipe PostgreSQL | Nullable | Default | Keterangan & Constraint |
|---|---|---|---|---|
| `id` | `BIGSERIAL` | NO | auto | Primary Key. |
| `import_job_id` | `BIGINT` | NO | - | FK ke `import_jobs.id` (`ON DELETE CASCADE`). |
| `column_index` | `SMALLINT` | NO | - | Indeks kolom 1-based (`1`, `2`, ...). |
| `column_letter` | `VARCHAR(8)` | NO | - | Huruf kolom Excel (`A`, `B`, ..., `AA`). |
| `source_header` | `VARCHAR(255)` | NO | - | Teks header asli yang terdeteksi di spreadsheet. |
| `normalized_header` | `VARCHAR(255)` | NO | - | Hasil normalisasi token header untuk matching. |
| `inferred_data_type` | `VARCHAR(32)` | NO | `'text'` | Hasil `DataProfilingService` (`nik_16`, `phone_id`, `email`, `date`, `rw_rt`, `text`, dll.). |
| `action` | `VARCHAR(16)` | NO | `'MAP'` | `'MAP'` \| `'SKIP'` \| `'MERGE'`. |
| `target_field_key` | `VARCHAR(100)` | YES | `NULL` | Key field dari `FieldSchemaRegistry` (`NULL` jika `SKIP`). |
| `suggested_field_key` | `VARCHAR(100)` | YES | `NULL` | Rekomendasi awal mesin sebelum diubah user (untuk telemetry akurasi). |
| `confidence_score` | `SMALLINT` | NO | `0` | `0..100`. |
| `confidence_tier` | `VARCHAR(16)` | NO | `'unmapped'` | `'high'` ($\ge 90$), `'medium'` (`70..89`), `'low'` (`1..69`), `'unmapped'` (`0`). |
| `match_reason` | `VARCHAR(128)` | YES | `NULL` | Contoh: `'Exact alias: nomor whatsapp'`, `'Fuzzy token (86%)'`, `'Mapping Profile'`, `'Manual user'`. |
| `is_manual_override` | `BOOLEAN` | NO | `false` | `true` jika pengguna mengubah target dari rekomendasi awal. |
| `transform_options` | `JSONB` | NO | `'{}'` | Aturan transformasi per kolom (e.g. `date_format`, `merge_separator`, `default_value`). |
| `sample_values` | `JSONB` | NO | `'[]'` | Maksimal 5 contoh nilai sel untuk tampilan UI Step 3 tanpa baca ulang file. |
| `created_at` / `updated_at` | `TIMESTAMP(0)` | YES | `NULL` | Timestamp standar. |

**Indeks & Constraint `import_mappings`:**
- `UNIQUE (import_job_id, column_letter)`
- `INDEX idx_import_mappings_target (import_job_id, target_field_key)`

---

### 3.4. Tabel `import_mapping_profiles` & `import_mapping_profile_versions`

Mendukung penyimpanan preset pemetaan reusable yang **terisolasi per `entity_type`**, **berversi**, dan **sadar perubahan skema (`schema_fingerprint`)**.

#### `import_mapping_profiles`
| Kolom | Tipe PostgreSQL | Nullable | Default | Keterangan & Constraint |
|---|---|---|---|---|
| `id` | `BIGSERIAL` | NO | auto | Primary Key. |
| `entity_type` | `VARCHAR(64)` | NO | - | Adapter target (`'petugas'`, `'master_wilayah'`, dll.). |
| `name` | `VARCHAR(120)` | NO | - | Nama profil (e.g. `"Format Petugas Kecamatan"`). |
| `description` | `TEXT` | YES | `NULL` | Deskripsi format file sumber. |
| `visibility_scope` | `VARCHAR(24)` | NO | `'scope'` | `'private'` (hanya pemilik), `'scope'` (unit/wilayah sama), `'global'` (seluruh admin entitas; hanya `SUPER-ADMIN`). |
| `owner_id` | `BIGINT` | YES | `NULL` | FK ke `users.id` (`ON DELETE SET NULL`). |
| `scope_key` | `VARCHAR(64)` | NO | `'global'` | Isolasi akses profil. |
| `active_version_id` | `BIGINT` | YES | `NULL` | Menunjuk ke versi aktif di `import_mapping_profile_versions`. |
| `usage_count` | `INTEGER` | NO | `0` | Jumlah pemakaian profil (faktor peringkat rekomendasi). |
| `last_used_at` | `TIMESTAMP(0)` | YES | `NULL` | Waktu terakhir digunakan. |
| `created_at` / `updated_at` | `TIMESTAMP(0)` | YES | `NULL` | Timestamp standar. |

#### `import_mapping_profile_versions`
| Kolom | Tipe PostgreSQL | Nullable | Default | Keterangan & Constraint |
|---|---|---|---|---|
| `id` | `BIGSERIAL` | NO | auto | Primary Key. |
| `profile_id` | `BIGINT` | NO | - | FK ke `import_mapping_profiles.id` (`ON DELETE CASCADE`). |
| `version_number` | `INTEGER` | NO | `1` | Nomor versi berurutan (`1, 2, 3...`). |
| `schema_fingerprint` | `CHAR(64)` | NO | - | Fingerprint `FieldSchemaRegistry` saat profil disimpan. Jika tidak sama dengan fingerprint adapter saat ini → profil ditandai **`incompatible`**. |
| `header_row` | `SMALLINT` | NO | `1` | Posisi baris header yang tersimpan. |
| `header_signature` | `JSONB` | NO | `'[]'` | Array normalized header names untuk pencocokan kemiripan ($\ge 70\%$). |
| `column_mappings` | `JSONB` | NO | `'[]'` | Definisi `[{source_header, normalized_header, action, target_field_key, transform_options}]`. |
| `created_by` | `BIGINT` | YES | `NULL` | FK ke `users.id` (`ON DELETE SET NULL`). |
| `created_at` / `updated_at` | `TIMESTAMP(0)` | YES | `NULL` | Timestamp standar. |

**Indeks `import_mapping_profiles` & `versions`:**
- `UNIQUE idx_import_profiles_unique_name (entity_type, scope_key, name)`
- `INDEX idx_import_profiles_lookup (entity_type, visibility_scope, last_used_at DESC)`
- `UNIQUE (profile_id, version_number)`

---

### 3.5. Tabel `import_staging_rows`

Jantung pemrosesan data dan pratinjau tanpa membebani memori Livewire. Setiap baris logis hasil pembacaan file (setelah penggabungan *continuation row* jika ada) disimpan di sini.

| Kolom | Tipe PostgreSQL | Nullable | Default | Keterangan & Constraint |
|---|---|---|---|---|
| `id` | `BIGSERIAL` | NO | auto | Primary Key. |
| `import_job_id` | `BIGINT` | NO | - | FK ke `import_jobs.id` (`ON DELETE CASCADE`). |
| `import_file_id` | `BIGINT` | NO | - | FK ke `import_files.id` (`ON DELETE CASCADE`). |
| `sheet_name` | `VARCHAR(128)` | NO | - | Nama worksheet asal baris. |
| `source_row_number` | `INTEGER` | NO | - | Nomor baris fisik 1-based pada worksheet Excel/CSV. |
| `row_index` | `INTEGER` | NO | - | Nomor urut logis 0-based dalam `import_job`. |
| `dedup_key_hash` | `CHAR(64)` | YES | `NULL` | HMAC/SHA-256 dari kunci deduplikasi adapter (untuk deteksi duplikat intra-file cepat via indeks SQL, tanpa memuat 50k baris ke PHP array). |
| `existing_record_id` | `BIGINT` | YES | `NULL` | Primary key record eksisting di tabel produksi yang cocok (`NULL` jika baris baru). |
| `row_action` | `VARCHAR(16)` | NO | `'insert'` | `'insert'` \| `'update'` \| `'identical'` \| `'skip'`. |
| `validation_status` | `VARCHAR(24)` | NO | `'valid'` | `'valid'` \| `'warning'` \| `'error'` \| `'duplicate_file'` \| `'duplicate_db'` \| `'conflict'`. |
| `is_skipped` | `BOOLEAN` | NO | `false` | Dapat di-toggle manual oleh user di Step 5 atau auto-skip jika `identical`. |
| `has_region_issue` | `BOOLEAN` | NO | `false` | `true` jika memerlukan konfirmasi/koreksi wilayah di Step 4. |
| `region_pair_key` | `VARCHAR(255)` | YES | `NULL` | Kunci pengelompokan koreksi massal: `"{norm_kec}|{norm_kel}"`. |
| `raw_values` | `JSONB` | NO | `'{}'` | Nilai asli file per `target_field_key` atau `column_letter` (**immutable**, tidak pernah ditimpa). |
| `normalized_values` | `JSONB` | NO | `'{}'` | Nilai hasil normalisasi & transformasi pipeline (sebelum/sesudah resolusi). |
| `resolved_relations` | `JSONB` | NO | `'{}'` | ID terpecahkan, contoh `{"kecamatan_id": 590, "kelurahan_id": 71755, "region_confidence": 96}`. |
| `manual_edits` | `JSONB` | NO | `'{}'` | Riwayat edit inline user di preview: `{"no_wa": {"before": "081...", "after": "6281...", "edited_by": 1, "at": "..."}}`. |
| `validation_errors` | `JSONB` | NO | `'{}'` | Error/warning terstruktur per kolom: `{"kelurahan_id": [{"severity": "error", "code": "HIERARCHY_MISMATCH", "message": "...", "received": "...", "expected": "...", "suggestion": "..."}]}`. |
| `diff_payload` | `JSONB` | NO | `'{}'` | Selisih terhadap record DB: `{"rw": {"old": "001", "new": "002"}}`. |
| `search_text` | `TEXT` | YES | `NULL` | Gabungan teks non-rahasia (lowercase, NIK ter-mask) untuk pencarian cepat Step 5 tanpa scan seluruh JSONB. |
| `execution_status` | `VARCHAR(16)` | NO | `'pending'` | `'pending'` \| `'inserted'` \| `'updated'` \| `'skipped'` \| `'failed'`. |
| `execution_error` | `TEXT` | YES | `NULL` | Error database runtime (jika ada kegagalan saat write batch). |
| `executed_at` | `TIMESTAMP(0)` | YES | `NULL` | Waktu baris diproses ke database produksi. |
| `created_at` / `updated_at` | `TIMESTAMP(0)` | YES | `NULL` | Timestamp standar. |

**Indeks Strategis `import_staging_rows` (Wajib untuk Paginasi & Worker Cursor $O(\log N)$):**
1. `UNIQUE idx_staging_job_row (import_job_id, row_index)` — cursor paging & detail lookup.
2. `INDEX idx_staging_preview_filter (import_job_id, validation_status, row_action, is_skipped, row_index)` — akselerasi filter tab Step 5 (`Valid`, `Warning`, `Error`, `Duplikat`, `Baru`, `Update`, `Skip`).
3. `INDEX idx_staging_exec_cursor (import_job_id, execution_status, is_skipped, id)` — cursor monotonic worker `ExecuteGenericImportJob` (`WHERE execution_status = 'pending' AND is_skipped = false AND id > ? ORDER BY id LIMIT 500`).
4. `INDEX idx_staging_dedup_hash (import_job_id, dedup_key_hash)` *(partial `WHERE dedup_key_hash IS NOT NULL`)* — deteksi duplikat intra-file pada SQL.
5. `INDEX idx_staging_region_pair (import_job_id, region_pair_key)` *(partial `WHERE has_region_issue = true`)* — pengelompokan Step 4 dan update massal 120+ baris dalam 1 query SQL.

> [!NOTE]
> **Keamanan PII pada `import_staging_rows`:**  
> Kolom yang bertipe sensitivitas `'pii'` (seperti `nik`) tidak boleh ditulis dalam bentuk plaintext penuh ke `search_text` maupun log, dan `raw_values` / `normalized_values` pada kolom `'secret'` (`password`) hanya menampung nilai hasil generate ter-mask atau dienkripsi dengan `Crypt::encryptString()` saat melewati staging hingga eksekusi selesai, lalu **segera di-scrub** menjadi `"[REDACTED]"` setelah `ExecuteGenericImportJob` selesai!

---

## 4. Kebijakan Siklus Hidup & Retensi Data (*Data Lifecycle & Retention Policy*)

Untuk menjaga pertumbuhan storage database PostgreSQL dan disk private tetap terkendali:

| Kategori Data | Masa Retensi Default | Mekanisme Pembersihan |
|---|---|---|
| **Draft Job Terbengkalai** (`status IN ('uploaded', 'configured', 'mapped', 'ready', 'reconciling', 'validating')`) | **24 jam** sejak `updated_at` | Command terjadwal harian `import:cleanup-stale` menghapus berkas fisik di private disk + menghapus baris staging terkait dan menandai job `expired` / terhapus. |
| **Berkas Mentah Terunggah** (`import_files` di `storage/app/private/imports/`) | **7 hari** setelah job selesai (`completed` / `completed_with_errors` / `failed`) | Dihapus otomatis oleh scheduler cleanup; field `deleted_from_disk_at` diisi untuk jejak audit. |
| **Staging Rows** (`import_staging_rows`) | **7 hari** (dapat dikonfigurasi di `config/import.php`) | Dihapus massal per chunk `10.000` baris via `DELETE` setelah masa retensi agar fitur *"Impor Ulang Baris Gagal"* tersedia selama 7 hari pasca import. |
| **Laporan Error Excel** (`error_report_path`) | **30 hari** | Dihapus dari disk private setelah 30 hari. |
| **Audit Header Jobs & Mappings** (`import_jobs`, `import_mappings`, `import_mapping_profiles`) | **365 hari** (atau permanen untuk profil aktif) | Dipertahankan ringan sebagai jejak audit operasional siapa mengimpor apa dan kapan. |
