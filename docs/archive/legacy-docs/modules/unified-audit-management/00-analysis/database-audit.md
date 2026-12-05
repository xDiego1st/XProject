# Database Schema & Storage Engine Audit

> **Modul**: Unified Audit & User Activity Management  
> **Mesin Basis Data**: PostgreSQL 16+ / JSONB Support  

---

## 1. Analisis Skema Tabel Existing

### 1.1 Tabel `advanced_audit_logs`
- **Migration**: `database/migrations/04_audit/2026_06_26_202958_create_advanced_audit_logs_table.php`
- **Kolom Kunci**:
  - `id` (bigint, PK)
  - `user_id` (foreignId nullOnDelete to `users.id`)
  - `actor_name` (varchar 150), `actor_role` (varchar 50)
  - `event_type` (varchar 50: `created`, `updated`, `deleted`, `restored`)
  - `auditable_type` (varchar 150), `auditable_id` (unsignedBigInteger)
  - `old_payload` (jsonb), `new_payload` (jsonb), `changed_columns` (jsonb)
  - `ip_address` (ipAddress), `user_agent` (text), `request_url` (text)
  - `hash_signature` (varchar 255) — SHA-256 chained hash
  - `created_at` (timestamp with timezone / useCurrent)
- **Indeks Saat Ini**:
  - B-Tree: `user_id`, `event_type`, `[auditable_type, auditable_id]`, `created_at`
  - GIN: `CREATE INDEX idx_adv_audit_jsonb_changes ON advanced_audit_logs USING GIN (changed_columns)`
- **Kekuatan Teknis**: Mendukung pencarian cepat kolom yang berubah via operator JSONB `@>` pada PostgreSQL.

---

### 1.2 Tabel `iam_audit_logs`
- **Migration**: `database/migrations/02_iam/2026_07_05_000011_create_iam_audit_logs_table.php`
- **Kolom Kunci**:
  - `id` (bigint, PK)
  - `actor_id` (foreignId nullOnDelete to `users.id`)
  - `actor_name` (varchar 150), `actor_role` (varchar 50)
  - `event_type` (varchar 80: dotted namespace e.g. `role.created`, `user.override_added`)
  - `target_type` (varchar 80), `target_id` (unsignedBigInteger), `target_name` (varchar 200)
  - `description` (text, human-readable)
  - `old_values` (jsonb), `new_values` (jsonb)
  - `ip_address` (ipAddress), `user_agent` (text)
  - `metadata` (jsonb default '{}')
  - `created_at` (timestamp useCurrent)
- **Indeks Saat Ini**:
  - B-Tree: `actor_id`, `event_type`, `[target_type, target_id]`, `created_at`
  - GIN: `idx_iam_audit_old_gin` on `old_values`, `idx_iam_audit_new_gin` on `new_values`

---

### 1.3 Tabel `iam_login_history`
- **Migration**: `database/migrations/02_iam/2026_07_05_000010_create_iam_login_history_table.php`
- **Kolom Kunci**:
  - `id` (bigint, PK)
  - `user_id` (foreignId nullOnDelete to `users.id`)
  - `email` (varchar 255)
  - `status` (varchar 20: `success`, `failed`, `blocked`)
  - `failure_reason` (varchar 100)
  - `ip_address` (ipAddress), `user_agent` (text)
  - `device_type` (varchar 30), `browser` (varchar 100), `os` (varchar 100)
  - `location_country` (varchar 100), `location_city` (varchar 100)
  - `session_id` (varchar 255), `metadata` (jsonb default '{}')
  - `created_at` (timestamp useCurrent)
- **Indeks Saat Ini**:
  - B-Tree: `user_id`, `status`, `ip_address`, `created_at`

---

### 1.4 Tabel `security_events`
- **Migration**: `database/migrations/04_audit/2026_06_26_174045_create_security_events_table.php`
- **Kolom Kunci**:
  - `id` (bigint, PK)
  - `event_type` (varchar 50)
  - `user_id` (foreignId nullOnDelete to `users.id`)
  - `ip_address` (ipAddress), `user_agent` (text)
  - `metadata` (jsonb)
  - `severity` (varchar 10 default 'info': `info`, `warning`, `critical`, `danger`)
  - `created_at`, `updated_at` (timestamps)

---

### 1.5 Tabel `paten_audit_logs`
- **Migration**: `database/migrations/05_features/2026_11_10_000001_create_paten_audit_logs_table.php`
- **Kolom Kunci**:
  - `id` (bigint, PK)
  - `occurred_at` (timestamp with timezone, useCurrent, index)
  - `actor_user_id` (foreignId nullOnDelete to `users.id`)
  - `actor_role` (varchar 64), `actor_unit_type` (varchar 32: KELURAHAN, KECAMATAN, KOTA, SYSTEM), `actor_unit_id` (unsignedBigInteger)
  - `event_category` (varchar 64: `PII_ACCESS`, `SUBMISSION`, `VERIFICATION`, `TTE_SIGNING`, `REVOCATION`, dll.)
  - `action_name` (varchar 128)
  - `auditable_type` (varchar), `auditable_id` (unsignedBigInteger) — polymorphic morphs
  - `old_values` (jsonb), `new_values` (jsonb)
  - `ip_address` (varchar 45), `user_agent` (text)
- **Indeks Komposit**:
  - `idx_paten_audit_actor_time` on `[actor_user_id, occurred_at]`
  - `idx_paten_audit_cat_time` on `[event_category, occurred_at]`
  - `idx_paten_audit_unit` on `[actor_unit_type, actor_unit_id]`

---

### 1.6 Tabel Legacy `audit_logs` (Deprecated)
- **Migration**: `database/migrations/04_audit/2026_06_26_180933_create_audit_logs_table.php`
- Status: Ditinggalkan sejak Modul 16/37. Berisi kolom `action`, `auditable_type`, `auditable_id`, `tags` (JSONB).

---

## 2. Analisis Perbandingan & Keputusan Arsitektur Penyimpanan

Untuk mengakomodasi kebutuhan **User Activity Log** tanpa merusak integritas sistem yang sudah berjalan, dilakukan analisis antara 2 pendekatan:

### Opsi 1: Menjejalkan Seluruh Aktivitas Pengguna ke `advanced_audit_logs`
- **Kelebihan**: Tidak menambah tabel baru.
- **Kelemahan & Risiko Fatal**:
  1. `advanced_audit_logs` dirancang untuk **model database mutations**. Memasukkan event seperti `EXPORT_EXCEL` atau `VIEW_CITIZEN_DOSSIER` akan membiarkan kolom `auditable_type`, `auditable_id`, `old_payload`, `new_payload`, dan `changed_columns` bernilai NULL pada jutaan baris data operasional.
  2. Beban hashing SHA-256 chaining akan meningkat drastis untuk aktivitas navigasi/read yang frekuensinya tinggi, menimbulkan potensi *bottleneck* queue job.
  3. Query diff viewer akan tercampur antara log data nyata dan log navigasi pengguna.

### Opsi 2: Skema Terpadu `user_activity_logs` yang Harmonis (Direkomendasikan)
- **Alasan Teknis**:
  1. Menggunakan skema yang berorientasi pada **User Journey & Action Context** (Aktor, Modul, Tindakan, Target Entitas, Waktu, Durasi, Tingkat Risiko, Metadata Operasional).
  2. Berbagi standar konvensi kolom dengan `iam_audit_logs` dan `advanced_audit_logs` (seperti `user_id`, `actor_name`, `actor_role`, `ip_address`, `user_agent`).
  3. Memiliki indeks komposit optimal untuk pencarian cepat berdasarkan waktu, modul, dan pengguna tanpa membebani tabel mutasi database.
  4. Didukung kolom `correlation_id` (UUIDv7) untuk menghubungkan aktivitas pengguna dengan entri di `advanced_audit_logs`, `security_events`, atau `iam_audit_logs`.

---

## 3. Desain Rinci Skema Tabel `user_activity_logs`

```sql
CREATE TABLE user_activity_logs (
    id BIGSERIAL PRIMARY KEY,
    
    -- Correlation & Tracing
    correlation_id UUID NOT NULL,               -- Menghubungkan satu siklus request pengguna
    session_id VARCHAR(255) NULL,               -- Referensi sesi aktif di tabel sessions/iam_login_history
    
    -- Actor Context
    user_id BIGINT NULL REFERENCES users(id) ON DELETE SET NULL,
    actor_name VARCHAR(150) NOT NULL,           -- Snapshot nama saat aktivitas terjadi
    actor_role VARCHAR(64) NOT NULL,            -- Snapshot peran aktif saat aktivitas terjadi
    actor_unit_type VARCHAR(32) NULL,           -- KELURAHAN / KECAMATAN / KOTA / SYSTEM
    actor_unit_id BIGINT NULL,
    
    -- Action & Classification
    module VARCHAR(64) NOT NULL,                -- e.g. 'e-surat', 'iam', 'master-data', 'auth', 'system'
    event_category VARCHAR(64) NOT NULL,        -- 'AUTHENTICATION', 'NAVIGATION', 'OPERATION', 'DATA_EXPORT', 'SENSITIVE_ACCESS', 'ADMINISTRATIVE'
    action VARCHAR(80) NOT NULL,                -- 'LOGIN', 'LOGOUT', 'VIEW_SERVICE', 'EXPORT_EXCEL', 'VERIFY_LETTER', 'DOWNLOAD_ATTACHMENT'
    description TEXT NOT NULL,                  -- Deskripsi human-readable
    
    -- Target Object (Optional)
    target_type VARCHAR(80) NULL,               -- e.g. 'PatenLetterSubmission', 'User', 'ServiceCatalog'
    target_id BIGINT NULL,
    target_name VARCHAR(255) NULL,              -- e.g. 'Surat Keterangan Usaha #SKU-2026-001'
    
    -- Technical Context
    ip_address INET NULL,
    user_agent TEXT NULL,
    device_type VARCHAR(30) NULL,               -- 'desktop', 'mobile', 'tablet'
    browser VARCHAR(50) NULL,
    os VARCHAR(50) NULL,
    request_url TEXT NULL,
    http_method VARCHAR(10) NULL,               -- 'GET', 'POST', 'PUT', 'DELETE'
    status VARCHAR(20) NOT NULL DEFAULT 'SUCCESS', -- 'SUCCESS', 'FAILED', 'BLOCKED', 'WARNING'
    risk_level VARCHAR(20) NOT NULL DEFAULT 'LOW', -- 'LOW', 'MEDIUM', 'HIGH', 'CRITICAL'
    execution_time_ms INTEGER NULL,             -- Durasi pemrosesan (ms)
    
    -- Flexible Extended Attributes
    metadata JSONB DEFAULT '{}'::jsonb,
    
    -- Timestamp (Append-Only)
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP NOT NULL
);

-- Indeks Performa B-Tree & Komposit
CREATE INDEX idx_ual_user_time ON user_activity_logs (user_id, created_at DESC);
CREATE INDEX idx_ual_category_time ON user_activity_logs (event_category, created_at DESC);
CREATE INDEX idx_ual_module_time ON user_activity_logs (module, created_at DESC);
CREATE INDEX idx_ual_action ON user_activity_logs (action);
CREATE INDEX idx_ual_correlation ON user_activity_logs (correlation_id);
CREATE INDEX idx_ual_risk_level ON user_activity_logs (risk_level) WHERE risk_level IN ('HIGH', 'CRITICAL');
CREATE INDEX idx_ual_created_at ON user_activity_logs (created_at DESC);

-- GIN Index untuk atribut JSONB metadata
CREATE INDEX idx_ual_metadata_gin ON user_activity_logs USING GIN (metadata);
```

---

## 4. Evaluasi Kapasitas, Partisi & Retensi

1. **Volume Estimasi**:
   - Rata-rata transaksi harian pengguna internal (Kelurahan & Kecamatan Pekanbaru): $\approx 2.000 - 5.000$ event/hari.
   - 1 tahun: $\approx 1.5 - 2$ juta baris data ($\approx 800\text{ MB} - 1.2\text{ GB}$).
2. **Kebutuhan Partisi (PostgreSQL Declarative Partitioning)**:
   - Volume di bawah 5 juta baris per tahun masih ditangani dengan sangat cepat oleh PostgreSQL via indeks komposit B-Tree dan GIN tanpa partisi wajib.
   - Namun disiapkan strategi **Range Partitioning by Month** (`PARTITION BY RANGE (created_at)`) untuk arsitektur jangka panjang (3+ tahun).
3. **Kebijakan Retensi**:
   - Log operasional aktif disimpan di database utama selama **12 bulan (1 tahun)**.
   - Data lebih lama dari 12 bulan di-prune atau diarsipkan ke cold storage (`storage/app/audit-archives/` atau S3 Cloud Storage) dalam format terenkripsi gzip JSON Lines (.jsonl.gz).
