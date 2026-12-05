# Backup Center — Database Schema

## Tables

### 1. `backups`

| Column | Type | Nullable | Default | Description |
|--------|------|----------|---------|-------------|
| id | BIGSERIAL | No | auto | Primary key |
| type | VARCHAR(20) | No | 'database' | Tipe: database, media, full |
| strategy | VARCHAR(20) | No | 'scheduled' | scheduled atau manual |
| filename | VARCHAR(255) | No | - | Nama file backup |
| path | TEXT | No | - | Full path file |
| disk | VARCHAR(50) | No | 'local' | Storage disk (local, s3, sftp) |
| size_bytes | BIGINT | Yes | 0 | Ukuran file dalam bytes |
| size_human | VARCHAR(20) | Yes | - | Ukuran readable ('15.2 MB') |
| checksum | VARCHAR(64) | Yes | - | SHA-256 hash |
| status | VARCHAR(20) | No | 'pending' | Status: pending, running, completed, failed, corrupted |
| started_at | TIMESTAMP | Yes | - | Waktu mulai |
| completed_at | TIMESTAMP | Yes | - | Waktu selesai |
| duration_seconds | INTEGER | Yes | 0 | Durasi dalam detik |
| tables_included | JSONB | Yes | - | Array nama tabel yang di-backup |
| metadata | JSONB | Yes | - | Info tambahan (pg_version, record counts) |
| error_message | TEXT | Yes | - | Pesan error jika gagal |
| retention_until | DATE | Yes | - | Tanggal auto-purge |
| created_by | BIGINT | Yes | - | FK ke users.id |
| created_at | TIMESTAMP | No | NOW() | Timestamp created |
| updated_at | TIMESTAMP | No | NOW() | Timestamp updated |
| deleted_at | TIMESTAMP | Yes | - | Soft delete |

**Indexes:**
- `idx_backups_status` — B-tree on status
- `idx_backups_type` — B-tree on type
- `idx_backups_created_at` — B-tree DESC on created_at
- `idx_backups_retention` — Partial index on retention_until WHERE NOT NULL

### 2. `backup_logs`

| Column | Type | Nullable | Default | Description |
|--------|------|----------|---------|-------------|
| id | BIGSERIAL | No | auto | Primary key |
| backup_id | BIGINT | No | - | FK ke backups.id (CASCADE) |
| level | VARCHAR(10) | No | 'info' | Level: info, warning, error |
| message | TEXT | No | - | Log message |
| context | JSONB | Yes | - | Context data |
| created_at | TIMESTAMP | No | NOW() | Timestamp |

### 3. `backup_schedules`

| Column | Type | Nullable | Default | Description |
|--------|------|----------|---------|-------------|
| id | BIGSERIAL | No | auto | Primary key |
| name | VARCHAR(100) | No | - | Nama schedule |
| type | VARCHAR(20) | No | 'database' | Tipe backup |
| cron_expression | VARCHAR(50) | No | - | Cron expression |
| is_active | BOOLEAN | No | true | Status aktif |
| retention_days | INTEGER | No | 30 | Hari retention |
| disk | VARCHAR(50) | No | 'local' | Target disk |
| notify_on_success | BOOLEAN | Yes | true | Notif sukses |
| notify_on_failure | BOOLEAN | Yes | true | Notif gagal |
| notify_channels | JSONB | Yes | '["database"]' | Channel notifikasi |
| last_run_at | TIMESTAMP | Yes | - | Terakhir dijalankan |
| last_status | VARCHAR(20) | Yes | - | Status terakhir |
| next_run_at | TIMESTAMP | Yes | - | Jadwal selanjutnya |
| created_at | TIMESTAMP | No | NOW() | Timestamp created |
| updated_at | TIMESTAMP | No | NOW() | Timestamp updated |

---

## ERD

```
backups ─────────┐
│ id (PK)        │
│ type            │
│ strategy        │
│ filename        │──── 1:N ────► backup_logs
│ status          │               │ backup_id (FK)
│ checksum        │               │ level
│ created_by (FK)─┼── N:1 ──► users   │ message
│ ...             │               │ ...
└─────────────────┘

backup_schedules (standalone)
│ id (PK)
│ name
│ cron_expression
│ is_active
│ ...
```

---

## Migration

```php
// database/migrations/xxxx_create_backups_tables.php
Schema::create('backups', function (Blueprint $table) {
    $table->id();
    $table->string('type', 20)->default('database');
    $table->string('strategy', 20)->default('scheduled');
    $table->string('filename');
    $table->text('path');
    $table->string('disk', 50)->default('local');
    $table->bigInteger('size_bytes')->default(0);
    $table->string('size_human', 20)->nullable();
    $table->string('checksum', 64)->nullable();
    $table->string('status', 20)->default('pending');
    $table->timestamp('started_at')->nullable();
    $table->timestamp('completed_at')->nullable();
    $table->integer('duration_seconds')->default(0);
    $table->jsonb('tables_included')->nullable();
    $table->jsonb('metadata')->nullable();
    $table->text('error_message')->nullable();
    $table->date('retention_until')->nullable();
    $table->foreignId('created_by')->nullable()->constrained('users');
    $table->timestamps();
    $table->softDeletes();

    $table->index('status');
    $table->index('type');
    $table->index(['created_at']);
});
```
