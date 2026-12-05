# 03. Desain Basis Data & Tabel Pendukung

## 1. Struktur Tabel Existing: `map_blocks`
Tabel utama `map_blocks` tetap dipertahankan tanpa perubahan destruktif:
- `id` (bigint, PK)
- `kecamatan_slug` (varchar 100)
- `kelurahan_slug` (varchar 100)
- `kelurahan_id` (bigint)
- `rw` (varchar 150)
- `rt` (varchar 150)
- `properties` (jsonb)
- `min_lat`, `max_lat`, `min_lng`, `max_lng` (double precision)
- `block_name` (varchar 150)
- `unique_hash` (varchar 64, UNIQUE)
- `geom` (geometry(Polygon,4326), GiST index)
- `created_at`, `updated_at` (timestamp)

---

## 2. Tabel Baru: `map_block_import_batches`
Menyimpan riwayat setiap sesi impor GeoJSON:
```sql
CREATE TABLE map_block_import_batches (
    id BIGSERIAL PRIMARY KEY,
    batch_code VARCHAR(32) NOT NULL UNIQUE,
    file_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    file_hash VARCHAR(64) NOT NULL,
    file_size BIGINT NOT NULL DEFAULT 0,
    import_strategy VARCHAR(50) NOT NULL DEFAULT 'insert_only',
    user_id BIGINT REFERENCES users(id) ON DELETE SET NULL,
    status VARCHAR(50) NOT NULL DEFAULT 'uploaded',
    total_features INT NOT NULL DEFAULT 0,
    imported_count INT NOT NULL DEFAULT 0,
    duplicate_count INT NOT NULL DEFAULT 0,
    metadata_conflict_count INT NOT NULL DEFAULT 0,
    invalid_count INT NOT NULL DEFAULT 0,
    skipped_count INT NOT NULL DEFAULT 0,
    failed_count INT NOT NULL DEFAULT 0,
    started_at TIMESTAMP NULL,
    completed_at TIMESTAMP NULL,
    summary_report JSONB NULL,
    error_message TEXT NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    deleted_at TIMESTAMP NULL
);
CREATE INDEX idx_mb_batches_status ON map_block_import_batches (status);
CREATE INDEX idx_mb_batches_user_id ON map_block_import_batches (user_id);
```

---

## 3. Tabel Baru: `map_block_import_items`
Menyimpan rincian pemrosesan setiap feature/polygon dalam batch:
```sql
CREATE TABLE map_block_import_items (
    id BIGSERIAL PRIMARY KEY,
    batch_id BIGINT NOT NULL REFERENCES map_block_import_batches(id) ON DELETE CASCADE,
    feature_index INT NOT NULL,
    block_name VARCHAR(150) NULL,
    kecamatan_raw VARCHAR(150) NULL,
    kelurahan_raw VARCHAR(150) NULL,
    kecamatan_id BIGINT NULL REFERENCES kecamatan(id) ON DELETE SET NULL,
    kelurahan_id BIGINT NULL REFERENCES kelurahan(id) ON DELETE SET NULL,
    rw VARCHAR(50) NULL,
    rt VARCHAR(50) NULL,
    geometry_type VARCHAR(50) NULL,
    unique_hash VARCHAR(64) NULL,
    status VARCHAR(50) NOT NULL DEFAULT 'ready',
    action_taken VARCHAR(50) NULL,
    error_reason TEXT NULL,
    map_block_id BIGINT NULL REFERENCES map_blocks(id) ON DELETE SET NULL,
    raw_properties JSONB NULL,
    min_lat DOUBLE PRECISION NULL,
    max_lat DOUBLE PRECISION NULL,
    min_lng DOUBLE PRECISION NULL,
    max_lng DOUBLE PRECISION NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL
);
CREATE INDEX idx_mb_items_batch_status ON map_block_import_items (batch_id, status);
CREATE INDEX idx_mb_items_hash ON map_block_import_items (unique_hash);
```

---

## 4. Tabel Baru: `map_block_import_mappings`
Menyimpan template/preset pemetaan atribut GeoJSON:
```sql
CREATE TABLE map_block_import_mappings (
    id BIGSERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT NULL,
    field_mappings JSONB NOT NULL,
    region_mappings JSONB NULL,
    is_default BOOLEAN NOT NULL DEFAULT FALSE,
    created_by BIGINT REFERENCES users(id) ON DELETE SET NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL
);
```
