# Database Design & Table Schema Specifications

> **Modul**: Unified Audit & User Activity Management  
> **Target Database**: PostgreSQL 16+  
> **Prinsip**: Append-Only, JSONB Native Operations, Time-Ordered UUIDv7  

---

## 1. Definisi Skema Tabel Baru: `user_activity_logs`

Tabel ini menampung seluruh rekam jejak aktivitas pengguna dan perjalanan operasional aplikasi.

```sql
CREATE TABLE user_activity_logs (
    id BIGSERIAL PRIMARY KEY,
    
    -- Correlation & Sesi
    correlation_id UUID NOT NULL,
    session_id VARCHAR(255) NULL,
    
    -- Konteks Aktor Pelaksana
    user_id BIGINT NULL,
    actor_name VARCHAR(150) NOT NULL,
    actor_role VARCHAR(64) NOT NULL,
    actor_unit_type VARCHAR(32) NULL, -- KELURAHAN / KECAMATAN / KOTA / SYSTEM
    actor_unit_id BIGINT NULL,
    
    -- Taksonomi & Klasifikasi Aksi
    module VARCHAR(64) NOT NULL,
    event_category VARCHAR(64) NOT NULL,
    action VARCHAR(80) NOT NULL,
    description TEXT NOT NULL,
    
    -- Target Objek Bisnis (Optional)
    target_type VARCHAR(80) NULL,
    target_id BIGINT NULL,
    target_name VARCHAR(255) NULL,
    
    -- Konteks Jaringan & Klien
    ip_address INET NULL,
    user_agent TEXT NULL,
    device_type VARCHAR(30) NULL,
    browser VARCHAR(50) NULL,
    os VARCHAR(50) NULL,
    request_url TEXT NULL,
    http_method VARCHAR(10) NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'SUCCESS',
    risk_level VARCHAR(20) NOT NULL DEFAULT 'LOW',
    execution_time_ms INTEGER NULL,
    
    -- Metadata Tambahan Fleksibel
    metadata JSONB NOT NULL DEFAULT '{}'::jsonb,
    
    -- Timestamp Transaksi
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP NOT NULL,
    
    -- Foreign Key Constraint
    CONSTRAINT fk_ual_user_id FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);
```

---

## 2. Penambahan Kolom Korelasi pada Tabel Existing (Schema Extension)

Untuk menghubungkan seluruh tabel audit ke dalam satu jejaring relasi `correlation_id`, ditambahkan kolom UUID nullable pada tabel-tabel existing:

### 2.1 Alter Table `advanced_audit_logs`
```sql
ALTER TABLE advanced_audit_logs 
ADD COLUMN IF NOT EXISTS correlation_id UUID NULL;

CREATE INDEX IF NOT EXISTS idx_adv_audit_correlation ON advanced_audit_logs (correlation_id);
```

### 2.2 Alter Table `iam_audit_logs`
```sql
ALTER TABLE iam_audit_logs 
ADD COLUMN IF NOT EXISTS correlation_id UUID NULL;

CREATE INDEX IF NOT EXISTS idx_iam_audit_correlation ON iam_audit_logs (correlation_id);
```

### 2.3 Alter Table `security_events`
```sql
ALTER TABLE security_events 
ADD COLUMN IF NOT EXISTS correlation_id UUID NULL;

CREATE INDEX IF NOT EXISTS idx_security_events_correlation ON security_events (correlation_id);
```

---

## 3. Rincian Kamus Kolom `user_activity_logs`

| Nama Kolom | Tipe Data PostgreSQL | Nullable | Nilai Default | Keterangan & Aturan Bisnis |
|---|---|:---:|:---:|---|
| `id` | `BIGSERIAL` | Tidak | Auto | Primary Key auto-incrementing. |
| `correlation_id` | `UUID` | Tidak | - | UUIDv7 time-ordered yang mengikat seluruh aktivitas dalam 1 request. |
| `session_id` | `VARCHAR(255)` | Ya | `NULL` | ID sesi browser pengguna (merujuk ke sesi aktif). |
| `user_id` | `BIGINT` | Ya | `NULL` | ID pengguna pelaksana (Foreign key ke `users.id`). NULL jika tamu/sistem. |
| `actor_name` | `VARCHAR(150)` | Tidak | - | Snapshot nama aktor saat aktivitas terjadi (kebal saat nama user diubah kelak). |
| `actor_role` | `VARCHAR(64)` | Tidak | - | Snapshot peran aktif saat aktivitas terjadi (e.g. `LURAH`, `CAMAT`). |
| `actor_unit_type`| `VARCHAR(32)` | Ya | `NULL` | Unit kerja (`KELURAHAN`, `KECAMATAN`, `KOTA`). |
| `actor_unit_id` | `BIGINT` | Ya | `NULL` | ID unit kerja (kelurahan_id / kecamatan_id). |
| `module` | `VARCHAR(64)` | Tidak | - | Modul induk (`e-surat`, `iam`, `master-data`, `system`, `auth`). |
| `event_category`| `VARCHAR(64)` | Tidak | - | `AUTHENTICATION`, `OPERATION`, `NAVIGATION`, `DATA_EXPORT`, dll. |
| `action` | `VARCHAR(80)` | Tidak | - | Nama aksi spesifik kanonikal (e.g. `VERIFY_SUBMISSION`). |
| `description` | `TEXT` | Tidak | - | Uraian naratif lengkap aktivitas dalam bahasa Indonesia. |
| `target_type` | `VARCHAR(80)` | Ya | `NULL` | Nama class model target (e.g. `PatenLetterSubmission`). |
| `target_id` | `BIGINT` | Ya | `NULL` | ID record target yang terpengaruh. |
| `target_name` | `VARCHAR(255)` | Ya | `NULL` | Label human-readable target (e.g. `SKU No. 004/BR/2026`). |
| `ip_address` | `INET` | Ya | `NULL` | Alamat IP IPv4 / IPv6 klien pengakses. |
| `user_agent` | `TEXT` | Ya | `NULL` | String User-Agent lengkap dari browser klien. |
| `device_type` | `VARCHAR(30)` | Ya | `NULL` | Jenis perangkat (`desktop`, `mobile`, `tablet`). |
| `browser` | `VARCHAR(50)` | Ya | `NULL` | Nama peramban web (`Chrome`, `Firefox`, `Safari`, `Edge`). |
| `os` | `VARCHAR(50)` | Ya | `NULL` | Sistem operasi klien (`Windows`, `macOS`, `Linux`, `Android`, `iOS`). |
| `request_url` | `TEXT` | Ya | `NULL` | URL lengkap yang diakses saat request dikirim. |
| `http_method` | `VARCHAR(10)` | Ya | `NULL` | Metode HTTP (`GET`, `POST`, `PUT`, `DELETE`). |
| `status` | `VARCHAR(20)` | Tidak | `'SUCCESS'` | Status hasil aksi (`SUCCESS`, `FAILED`, `BLOCKED`, `WARNING`). |
| `risk_level` | `VARCHAR(20)` | Tidak | `'LOW'` | Tingkat risiko audit (`LOW`, `MEDIUM`, `HIGH`, `CRITICAL`). |
| `execution_time_ms`| `INTEGER` | Ya | `NULL` | Waktu eksekusi backend dalam milidetik. |
| `metadata` | `JSONB` | Tidak | `'{}'::jsonb`| Payload JSON fleksibel untuk atribut tambahan. |
| `created_at` | `TIMESTAMPTZ` | Tidak | `NOW()` | Waktu kejadian dicatat ke basis data. |
