# Database Architecture
**Module**: 18 — Cloud Storage Management Center

Sistem database untuk modul ini dirancang dengan normalisasi yang ketat namun memanfaatkan kapabilitas JSONB PostgreSQL untuk menampung konfigurasi dinamis yang bervariasi antar-provider (misal konfigurasi AWS S3 berbeda strukturnya dengan Google Drive).

## 1. Daftar Tabel (Tables)

### 1.1. `cloud_storage_providers`
Tabel *master* referensi jenis cloud provider (misal: Google Drive, Amazon S3). Tabel ini umumnya bersifat *seed-only* dan statis.

| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | uuid | PK | Primary Key |
| `name` | varchar(100) | Unique | Nama provider (e.g., 'Google Drive') |
| `driver` | varchar(50) | Unique | Identifier internal (e.g., 'google', 's3') |
| `icon` | varchar(255) | Nullable | Path/class logo SVG |
| `is_active` | boolean | Default: true | Status global provider |
| *Timestamps & Audit* | | | `created_at`, `updated_at`, `created_by`, `updated_by`, `deleted_at` |

### 1.2. `cloud_storage_accounts`
Mewakili koneksi riil dari sebuah provider. Satu provider (S3) bisa memiliki banyak akun (S3 Tim IT, S3 Tim Finance).

| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | uuid | PK | Primary Key |
| `provider_id` | uuid | FK (`providers`) | Relasi ke master provider |
| `account_name` | varchar(150) | | Alias akun (e.g., 'G-Drive Backup Utama') |
| `status` | varchar(50) | | Enum: 'connected', 'disconnected', 'error' |
| `is_default` | boolean | Default: false | Akun utama yang digunakan otomatis |
| `priority` | int | Default: 0 | Prioritas jika terjadi failover / auto-upload |
| *Timestamps & Audit* | | | |

### 1.3. `cloud_storage_connections`
Menyimpan kredensial spesifik secara terpisah untuk mempermudah enkripsi. Data token wajib di-*cast* ke `encrypted` di Laravel model.

| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | uuid | PK | Primary Key |
| `account_id` | uuid | FK (`accounts`), Unique | Relasi 1-to-1 ke akun |
| `client_id` | text | Nullable, Encrypted| OAuth Client ID / Access Key |
| `client_secret`| text | Nullable, Encrypted| OAuth Secret / Secret Key |
| `access_token` | text | Nullable, Encrypted| Token Sesi saat ini |
| `refresh_token`| text | Nullable, Encrypted| Token jangka panjang (Google Drive) |
| `token_expires_at`| timestamp| Nullable | Waktu kadaluwarsa access token |
| *Timestamps & Audit* | | | |

### 1.4. `cloud_storage_provider_settings`
Pengaturan spesifik masing-masing akun, memanfaatkan fitur `JSONB` karena propertinya sangat dinamis.

| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | uuid | PK | Primary Key |
| `account_id` | uuid | FK (`accounts`), Unique | Relasi 1-to-1 ke akun |
| `upload_policy`| jsonb | | Pengaturan (auto_upload, retry, dll) |
| `naming_rules` | jsonb | | Format string: `{strategy}-{date}.zip` |
| `folder_mapping`| jsonb | | Format root, environment, YYYY/MM/DD, dll. |
| *Timestamps & Audit* | | | |

### 1.5. `cloud_storage_uploads`
Antrean tugas (*Queue*) untuk proses unggah file spesifik ke spesifik akun cloud.

| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | uuid | PK | Primary Key |
| `account_id` | uuid | FK (`accounts`) | Tujuan cloud |
| `backup_log_id`| uuid | FK (`backups`) | Mengacu ke Module 02 - Backup Center |
| `status` | varchar(50) | | Enum: pending, uploading, paused, completed, failed, retrying, cancelled |
| `file_name` | varchar(255) | | Nama target (setelah konversi `naming_rules`) |
| `folder_path` | varchar(500) | | Direktori absolut/virtual di cloud tujuan |
| `cloud_file_id`| varchar(255) | Nullable | ID unik dari provider (berguna untuk API delete/restore) |
| `cloud_url` | text | Nullable | Direct web link |
| `file_size_bytes`| bigint | | Ukuran riil file yang akan diunggah |
| `checksum` | varchar(255) | Nullable | MD5/SHA256 untuk verifikasi integritas |
| `retry_count` | int | Default: 0 | Jumlah percobaan gagal |
| `started_at` | timestamp| Nullable | Waktu upload dimulai |
| `completed_at` | timestamp| Nullable | Waktu upload selesai |
| `worker_id` | varchar(100) | Nullable | Nama proses queue / horizon |
| *Timestamps & Audit* | | | |

### 1.6. `cloud_storage_upload_logs`
Tabel relasional (1-to-Many) ke `uploads` untuk melacak *progress* dan mencatat *error* parsial.

| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | uuid | PK | Primary Key |
| `upload_id` | uuid | FK (`uploads`) | Relasi ke Upload Queue |
| `status` | varchar(50) | | Enum: chunk_sent, error, verification_failed |
| `message` | text | Nullable | Penjelasan detail log (contoh: "Timeout on byte 4096") |
| *Timestamps* | | | Hanya `created_at` |

### 1.7. `cloud_storage_health_checks`
Catatan ping/monitoring untuk memastikan provider dalam kondisi *healthy*.

| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | uuid | PK | Primary Key |
| `account_id` | uuid | FK (`accounts`) | |
| `is_healthy` | boolean | | |
| `latency_ms` | int | | |
| `api_response_code`| int | | HTTP Status (e.g. 200, 401) |
| `checked_at` | timestamp| | |

---

## 2. Struktur JSONB

### `upload_policy` (Contoh JSON)
```json
{
  "auto_upload": true,
  "trigger": "after_backup_success",
  "chunk_upload": true,
  "chunk_size_mb": 5,
  "parallel_upload": false,
  "retry": {
    "enabled": true,
    "max_attempts": 3,
    "interval_minutes": 15
  },
  "security": {
    "compression": true,
    "encryption": false,
    "checksum_verification": true
  },
  "bandwidth": {
    "limit_kbps": 0, 
    "max_upload_size_mb": 0
  },
  "overwrite_policy": "append_timestamp"
}
```

### `folder_mapping` (Contoh JSON)
```json
{
  "root_folder_name": "StarterProject Backup",
  "root_folder_id": "1A2B3C...", 
  "use_environment_folder": true,
  "use_type_folder": true,
  "archive_structure": {
    "use_year": true,
    "use_month": true,
    "use_date": false,
    "format": "YYYY/MM"
  }
}
```

---

## 3. Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    BACKUP {
        uuid id PK
        string status
        int size
    }
    CLOUD_STORAGE_PROVIDERS {
        uuid id PK
        string name
        string driver
    }
    CLOUD_STORAGE_ACCOUNTS {
        uuid id PK
        uuid provider_id FK
        string status
    }
    CLOUD_STORAGE_CONNECTIONS {
        uuid id PK
        uuid account_id FK
        string client_id
        string access_token
    }
    CLOUD_STORAGE_PROVIDER_SETTINGS {
        uuid id PK
        uuid account_id FK
        jsonb upload_policy
        jsonb folder_mapping
    }
    CLOUD_STORAGE_UPLOADS {
        uuid id PK
        uuid account_id FK
        uuid backup_log_id FK
        string status
    }
    CLOUD_STORAGE_UPLOAD_LOGS {
        uuid id PK
        uuid upload_id FK
        string status
        string message
    }
    CLOUD_STORAGE_HEALTH_CHECKS {
        uuid id PK
        uuid account_id FK
        boolean is_healthy
    }

    CLOUD_STORAGE_PROVIDERS ||--o{ CLOUD_STORAGE_ACCOUNTS : "has many"
    CLOUD_STORAGE_ACCOUNTS ||--o| CLOUD_STORAGE_CONNECTIONS : "has one"
    CLOUD_STORAGE_ACCOUNTS ||--o| CLOUD_STORAGE_PROVIDER_SETTINGS : "has one"
    CLOUD_STORAGE_ACCOUNTS ||--o{ CLOUD_STORAGE_UPLOADS : "receives"
    CLOUD_STORAGE_ACCOUNTS ||--o{ CLOUD_STORAGE_HEALTH_CHECKS : "monitors"
    BACKUP ||--o{ CLOUD_STORAGE_UPLOADS : "is uploaded via"
    CLOUD_STORAGE_UPLOADS ||--o{ CLOUD_STORAGE_UPLOAD_LOGS : "logs"
```
