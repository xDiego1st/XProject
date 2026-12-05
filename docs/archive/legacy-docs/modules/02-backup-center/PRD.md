# Backup Center — Module PRD

## Module 02: Backup Center

> **Priority**: P0 (Critical) | **Sprint**: 5.2 | **Effort**: 8 days  
> **Role Access**: SUPER-ADMIN (Level 8), ADMIN view-only

---

## 1. Overview

Backup Center adalah modul kritis yang mengelola seluruh proses backup dan restore data SURVEYOR. Mengingat data yang dikelola adalah **data kependudukan resmi** Kota Pekanbaru (NIK, No KK, data demografi), modul ini dirancang dengan standar enterprise-grade untuk memastikan **zero data loss**.

### 1.1 Problem Statement
- Backup saat ini dilakukan secara manual via SSH
- Tidak ada monitoring apakah backup berhasil atau gagal
- Tidak ada verifikasi integritas backup
- Proses restore rumit dan memerlukan keahlian teknis
- Tidak ada retention policy — backup lama tidak otomatis dihapus
- Tidak ada notifikasi jika backup gagal

### 1.2 Solution
Dashboard backup yang fully automated dengan scheduling, integrity verification, one-click restore, retention policy, dan multi-channel notification.

---

## 2. User Stories

| ID | Story | Priority |
|----|-------|----------|
| US-02.1 | Sebagai SUPER-ADMIN, saya ingin backup database berjalan otomatis 3x/hari | Must |
| US-02.2 | Sebagai SUPER-ADMIN, saya ingin trigger backup manual kapan saja | Must |
| US-02.3 | Sebagai SUPER-ADMIN, saya ingin melihat history semua backup (status, ukuran, durasi) | Must |
| US-02.4 | Sebagai SUPER-ADMIN, saya ingin backup terverifikasi integritasnya (checksum) | Must |
| US-02.5 | Sebagai SUPER-ADMIN, saya ingin restore dari backup tertentu dengan wizard | Must |
| US-02.6 | Sebagai SUPER-ADMIN, saya ingin backup lama otomatis dihapus sesuai retention policy | Must |
| US-02.7 | Sebagai SUPER-ADMIN, saya ingin notifikasi (WA/Email) saat backup berhasil/gagal | Must |
| US-02.8 | Sebagai SUPER-ADMIN, saya ingin backup media files terpisah dari database | Should |
| US-02.9 | Sebagai SUPER-ADMIN, saya ingin download backup file ke local | Should |
| US-02.10 | Sebagai SUPER-ADMIN, saya ingin sync backup ke remote server/cloud | Should |
| US-02.11 | Sebagai ADMIN, saya ingin melihat status backup terakhir (view-only) | Should |

---

## 3. Database Schema

### 3.1 Table: `backups`

```sql
CREATE TABLE backups (
    id              BIGSERIAL PRIMARY KEY,
    type            VARCHAR(20) NOT NULL DEFAULT 'database',  -- database, media, full
    strategy        VARCHAR(20) NOT NULL DEFAULT 'scheduled',  -- scheduled, manual
    filename        VARCHAR(255) NOT NULL,
    path            TEXT NOT NULL,
    disk            VARCHAR(50) NOT NULL DEFAULT 'local',     -- local, s3, sftp
    size_bytes      BIGINT DEFAULT 0,
    size_human      VARCHAR(20),                               -- '15.2 MB'
    checksum        VARCHAR(64),                               -- SHA-256 hash
    status          VARCHAR(20) NOT NULL DEFAULT 'pending',    -- pending, running, completed, failed, corrupted
    started_at      TIMESTAMP,
    completed_at    TIMESTAMP,
    duration_seconds INTEGER DEFAULT 0,
    tables_included JSONB,                                     -- ['users', 'survey_answers', ...]
    metadata        JSONB,                                     -- pg_version, record counts, etc
    error_message   TEXT,
    retention_until DATE,                                      -- auto-purge setelah tanggal ini
    created_by      BIGINT REFERENCES users(id),
    created_at      TIMESTAMP NOT NULL DEFAULT NOW(),
    updated_at      TIMESTAMP NOT NULL DEFAULT NOW(),
    deleted_at      TIMESTAMP                                  -- soft delete
);

CREATE INDEX idx_backups_status ON backups(status);
CREATE INDEX idx_backups_type ON backups(type);
CREATE INDEX idx_backups_created_at ON backups(created_at DESC);
CREATE INDEX idx_backups_retention ON backups(retention_until) WHERE retention_until IS NOT NULL;
```

### 3.2 Table: `backup_logs`

```sql
CREATE TABLE backup_logs (
    id              BIGSERIAL PRIMARY KEY,
    backup_id       BIGINT REFERENCES backups(id) ON DELETE CASCADE,
    level           VARCHAR(10) NOT NULL DEFAULT 'info', -- info, warning, error
    message         TEXT NOT NULL,
    context         JSONB,
    created_at      TIMESTAMP NOT NULL DEFAULT NOW()
);

CREATE INDEX idx_backup_logs_backup_id ON backup_logs(backup_id);
```

### 3.3 Table: `backup_schedules`

```sql
CREATE TABLE backup_schedules (
    id              BIGSERIAL PRIMARY KEY,
    name            VARCHAR(100) NOT NULL,
    type            VARCHAR(20) NOT NULL DEFAULT 'database',
    cron_expression VARCHAR(50) NOT NULL,           -- '0 6,14,22 * * *'
    is_active       BOOLEAN NOT NULL DEFAULT true,
    retention_days  INTEGER NOT NULL DEFAULT 30,
    disk            VARCHAR(50) NOT NULL DEFAULT 'local',
    notify_on_success BOOLEAN DEFAULT true,
    notify_on_failure BOOLEAN DEFAULT true,
    notify_channels JSONB DEFAULT '["database"]',   -- ["whatsapp", "email", "database"]
    last_run_at     TIMESTAMP,
    last_status     VARCHAR(20),
    next_run_at     TIMESTAMP,
    created_at      TIMESTAMP NOT NULL DEFAULT NOW(),
    updated_at      TIMESTAMP NOT NULL DEFAULT NOW()
);
```

---

## 4. UI Design

### 4.1 Main Dashboard

```
┌──────────────────────────────────────────────────────────────────┐
│ 💾 BACKUP CENTER                                     [Manual Backup]│
├──────────────────────────────────────────────────────────────────┤
│                                                                   │
│  ┌──────────────┐ ┌──────────────┐ ┌──────────────┐ ┌──────────┐│
│  │ Total Backups │ │ Last Backup  │ │ Storage Used │ │ Health   ││
│  │     127       │ │ 2h 15m ago   │ │  2.8 GB      │ │ 🟢 OK   ││
│  │  📈 +3 today  │ │ ✅ Success   │ │  of 50 GB    │ │ 100% ok  ││
│  └──────────────┘ └──────────────┘ └──────────────┘ └──────────┘│
│                                                                   │
│  ┌─── BACKUP SCHEDULES ─────────────────────────────────────────┐│
│  │ ⏰ DB Backup Pagi    │ 06:00 daily │ ✅ Aktif │ Terakhir: OK ││
│  │ ⏰ DB Backup Siang   │ 14:00 daily │ ✅ Aktif │ Terakhir: OK ││
│  │ ⏰ DB Backup Malam   │ 22:00 daily │ ✅ Aktif │ Terakhir: OK ││
│  │ ⏰ Full Backup Weekly │ Minggu 02:00│ ✅ Aktif │ Terakhir: OK ││
│  │ ⏰ Media Backup Daily │ 01:00 daily │ ✅ Aktif │ Terakhir: OK ││
│  └──────────────────────────────────────────────────────────────┘│
│                                                                   │
│  ┌─── BACKUP HISTORY ── [Filter] ── [Search] ──────────────────┐│
│  │ # │ Type     │ Status    │ Size    │ Duration │ Date         ││
│  │───┼──────────┼───────────┼─────────┼──────────┼──────────────││
│  │ 1 │ Database │ ✅ OK     │ 15.2 MB │ 23s      │ 26/06 14:00 ││
│  │ 2 │ Database │ ✅ OK     │ 15.1 MB │ 22s      │ 26/06 06:00 ││
│  │ 3 │ Media    │ ✅ OK     │ 1.2 GB  │ 5m 12s   │ 26/06 01:00 ││
│  │ 4 │ Database │ ❌ Failed │ -       │ -        │ 25/06 22:00 ││
│  │ 5 │ Full     │ ✅ OK     │ 3.5 GB  │ 12m 45s  │ 22/06 02:00 ││
│  │                                                               ││
│  │ [Actions: 👁 Detail │ ⬇ Download │ 🔄 Restore │ 🗑 Delete] ││
│  └──────────────────────────────────────────────────────────────┘│
│                                                                   │
│  ┌─── RETENTION POLICY ─────────────────────────────────────────┐│
│  │ Daily backups:   retain 30 days  (auto-purge older)          ││
│  │ Weekly backups:  retain 12 weeks                              ││
│  │ Monthly backups: retain 12 months                             ││
│  │ Next auto-purge: 27/06/2026 03:00                            ││
│  │ Space to reclaim: ~850 MB (23 old backups)                   ││
│  └──────────────────────────────────────────────────────────────┘│
│                                                                   │
└──────────────────────────────────────────────────────────────────┘
```

### 4.2 Restore Wizard (Modal)

```
┌────────────────────────── RESTORE WIZARD ──────────────────────┐
│                                                                 │
│  Step 1 of 3: Pilih Backup                                     │
│  ┌─────────────────────────────────────────────────────────────┐│
│  │ ○ Backup #127 - Database - 26/06/2026 14:00 (15.2 MB) ✅   ││
│  │ ● Backup #126 - Database - 26/06/2026 06:00 (15.1 MB) ✅   ││
│  │ ○ Backup #123 - Full     - 22/06/2026 02:00 (3.5 GB)  ✅   ││
│  └─────────────────────────────────────────────────────────────┘│
│                                                                 │
│  ⚠️ WARNING: Restore akan mengganti data saat ini!             │
│  ⚠️ Pastikan backup saat ini sudah dibuat sebelum restore.     │
│                                                                 │
│  Step 2 of 3: Konfirmasi                                       │
│  ┌─────────────────────────────────────────────────────────────┐│
│  │ Backup yang dipilih: #126 - 26/06/2026 06:00                ││
│  │ Checksum: SHA256 ✅ Verified                                ││
│  │ Ukuran: 15.1 MB                                             ││
│  │                                                              ││
│  │ ☑ Saya memahami bahwa data saat ini akan ditimpa            ││
│  │ ☑ Backup terbaru sudah dibuat                               ││
│  │                                                              ││
│  │ Ketik "RESTORE" untuk konfirmasi: [____________]            ││
│  └─────────────────────────────────────────────────────────────┘│
│                                                                 │
│  Step 3 of 3: Progress                                         │
│  ┌─────────────────────────────────────────────────────────────┐│
│  │ [████████████░░░░░░░░] 65% - Restoring tables...            ││
│  │ ✅ Backup verified                                          ││
│  │ ✅ Current data backed up                                   ││
│  │ 🔄 Restoring tables... (23/35)                              ││
│  │ ⏳ Rebuilding indexes                                       ││
│  │ ⏳ Refreshing materialized views                            ││
│  └─────────────────────────────────────────────────────────────┘│
│                                                                 │
│                                    [Cancel]  [Next / Restore]   │
└─────────────────────────────────────────────────────────────────┘
```

---

## 5. Implementation

### 5.1 Component (Livewire)

```php
<?php
namespace App\Livewire\System;

use App\Models\Backup;
use App\Traits\WithCustomPagination;
use App\Traits\WithTableFilter;
use Livewire\Component;

class BackupCenter extends Component
{
    use WithCustomPagination, WithTableFilter;

    // Filter properties
    public $filter_type = '';
    public $filter_status = '';
    public $filter_date_from = '';
    public $filter_date_to = '';

    public $typeOptions = [
        ['value' => 'database', 'label' => 'Database'],
        ['value' => 'media', 'label' => 'Media'],
        ['value' => 'full', 'label' => 'Full'],
    ];

    public $statusOptions = [
        ['value' => 'completed', 'label' => 'Berhasil'],
        ['value' => 'failed', 'label' => 'Gagal'],
        ['value' => 'running', 'label' => 'Berjalan'],
        ['value' => 'pending', 'label' => 'Menunggu'],
    ];

    // ═══════════════════════════════════════════════
    // FILTER DEFINITIONS (required by WithTableFilter)
    // ═══════════════════════════════════════════════

    protected function filterDefinitions(): array
    {
        return [
            'filter_type' => ['field' => 'type', 'operator' => 'exact'],
            'filter_status' => ['field' => 'status', 'operator' => 'exact'],
            'filter_date_from' => [
                'type' => 'callback',
                'callback' => fn($query, $value) => $query->whereDate('created_at', '>=', $value),
            ],
            'filter_date_to' => [
                'type' => 'callback',
                'callback' => fn($query, $value) => $query->whereDate('created_at', '<=', $value),
            ],
        ];
    }

    public function filterFields(): array
    {
        return [
            [
                'key' => 'filter_type',
                'label' => 'Tipe Backup',
                'type' => 'select',
                'options' => 'typeOptions',
                'placeholder' => 'Semua Tipe',
                'col' => 'col-md-3 col-sm-6',
            ],
            [
                'key' => 'filter_status',
                'label' => 'Status',
                'type' => 'select',
                'options' => 'statusOptions',
                'placeholder' => 'Semua Status',
                'col' => 'col-md-3 col-sm-6',
            ],
            [
                'key' => 'filter_date_from',
                'label' => 'Dari Tanggal',
                'type' => 'date',
                'placeholder' => 'Dari tanggal...',
                'col' => 'col-md-3 col-sm-6',
            ],
            [
                'key' => 'filter_date_to',
                'label' => 'Sampai Tanggal',
                'type' => 'date',
                'placeholder' => 'Sampai tanggal...',
                'col' => 'col-md-3 col-sm-6',
            ],
        ];
    }

    // ... search, render methods following TableUserList pattern
}
```

### 5.2 Backup Service

```php
<?php
namespace App\Services\System;

class BackupService
{
    public function createDatabaseBackup(string $strategy = 'manual'): Backup;
    public function createMediaBackup(): Backup;
    public function createFullBackup(): Backup;
    public function verifyIntegrity(Backup $backup): bool;
    public function restore(Backup $backup): void;
    public function download(Backup $backup): StreamedResponse;
    public function delete(Backup $backup): void;
    public function applyRetentionPolicy(): int; // returns deleted count
    public function syncToRemote(Backup $backup, string $disk): void;
    public function getStatistics(): array;
}
```

### 5.3 Backup Job

```php
<?php
namespace App\Jobs\System;

class BackupDatabaseJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public string $type = 'database',
        public string $strategy = 'scheduled',
        public ?int $createdBy = null,
    ) {}

    public function handle(BackupService $service): void
    {
        // 1. Create backup record
        // 2. Execute pg_dump
        // 3. Compress with gzip
        // 4. Calculate checksum
        // 5. Update record
        // 6. Send notification
    }

    public int $tries = 3;
    public int $backoff = 60;
    public string $queue = 'backups';
}
```

### 5.4 Scheduler (Console/Kernel)

```php
// routes/console.php or bootstrap/app.php

// Database backup 3x/hari
$schedule->job(new BackupDatabaseJob('database', 'scheduled'))
    ->dailyAt('06:00')
    ->name('backup:database:morning')
    ->withoutOverlapping();

$schedule->job(new BackupDatabaseJob('database', 'scheduled'))
    ->dailyAt('14:00')
    ->name('backup:database:afternoon')
    ->withoutOverlapping();

$schedule->job(new BackupDatabaseJob('database', 'scheduled'))
    ->dailyAt('22:00')
    ->name('backup:database:evening')
    ->withoutOverlapping();

// Media backup 1x/hari
$schedule->job(new BackupDatabaseJob('media', 'scheduled'))
    ->dailyAt('01:00')
    ->name('backup:media:daily')
    ->withoutOverlapping();

// Full backup 1x/minggu
$schedule->job(new BackupDatabaseJob('full', 'scheduled'))
    ->weeklyOn(0, '02:00')
    ->name('backup:full:weekly')
    ->withoutOverlapping();

// Retention policy cleanup
$schedule->command('backup:purge-old')
    ->dailyAt('03:00')
    ->name('backup:purge')
    ->withoutOverlapping();

// Integrity check
$schedule->command('backup:verify-integrity')
    ->weeklyOn(1, '04:00')
    ->name('backup:verify');
```

---

## 6. Backup Strategy

### 6.1 Multi-Tier Backup

```
┌───────────────────────────────────────────────────────────┐
│                    BACKUP STRATEGY                         │
├───────────────────────────────────────────────────────────┤
│                                                            │
│  Tier 1: LOCAL BACKUP                                      │
│  ├── Database: pg_dump → gzip → /storage/backups/db/      │
│  ├── Media: tar → gzip → /storage/backups/media/          │
│  ├── Schedule: 3x/hari (DB), 1x/hari (Media)             │
│  └── Retention: 30 hari                                    │
│                                                            │
│  Tier 2: REMOTE BACKUP (Optional)                         │
│  ├── rsync ke server backup eksternal                     │
│  ├── Schedule: 1x/hari (setelah backup selesai)          │
│  └── Retention: 90 hari                                    │
│                                                            │
│  Tier 3: COLD STORAGE (Future)                            │
│  ├── Upload ke S3-compatible storage                      │
│  ├── Schedule: 1x/minggu (full backup)                    │
│  └── Retention: 1 tahun                                    │
│                                                            │
│  INTEGRITY VERIFICATION                                    │
│  ├── SHA-256 checksum pada setiap backup                  │
│  ├── Weekly test restore ke staging                       │
│  └── Quarterly full DR drill                              │
│                                                            │
└───────────────────────────────────────────────────────────┘
```

### 6.2 Retention Policy

| Backup Type | Frequency | Retention | Auto-Purge |
|-------------|-----------|-----------|------------|
| Database (daily) | 3x/hari | 30 hari | Ya |
| Media (daily) | 1x/hari | 14 hari | Ya |
| Full (weekly) | 1x/minggu | 12 minggu | Ya |
| Monthly archive | 1x/bulan (hari pertama) | 12 bulan | Ya |
| Manual | On-demand | 90 hari (default) | Ya (configurable) |

---

## 7. Notification Rules

| Event | Severity | Channels | Template |
|-------|----------|----------|----------|
| Backup completed | Info | Database, Email | "Backup {type} berhasil. Ukuran: {size}, Durasi: {duration}" |
| Backup failed | Critical | Database, WA, Email | "⚠️ Backup {type} GAGAL! Error: {message}. Tindakan segera diperlukan." |
| Backup corrupted | Critical | Database, WA, Email, Phone | "🔴 CRITICAL: Backup #{id} terdeteksi CORRUPT! Checksum mismatch." |
| Retention purge | Info | Database | "Retention: {count} backup lama dihapus. Space freed: {size}" |
| Storage warning | Warning | Database, WA | "⚠️ Backup storage hampir penuh: {percentage}% terpakai" |
| Restore started | Warning | Database, WA | "⚠️ Proses restore dimulai oleh {user}. Sistem mungkin tidak tersedia." |
| Restore completed | Info | Database, WA, Email | "✅ Restore berhasil dari backup #{id}. Sistem kembali normal." |

---

## 8. Testing

| Test | Type | Description |
|------|------|-------------|
| `test_backup_database_creates_file` | Unit | pg_dump menghasilkan file |
| `test_backup_checksum_verified` | Unit | SHA-256 match |
| `test_backup_retention_purges_old` | Unit | Auto-delete old backups |
| `test_restore_replaces_data` | Integration | Data diganti dari backup |
| `test_super_admin_can_trigger_backup` | Feature | Access control |
| `test_admin_can_view_backup_status` | Feature | View-only access |
| `test_notification_sent_on_failure` | Feature | Alert system |
| `test_backup_schedule_runs` | Feature | Cron schedule |

---

## 9. Acceptance Criteria

| # | Kriteria | Status |
|---|---------|--------|
| 1 | Backup database otomatis 3x/hari berhasil | 🔲 |
| 2 | Manual backup dapat di-trigger oleh SUPER-ADMIN | 🔲 |
| 3 | History backup menampilkan status, ukuran, durasi | 🔲 |
| 4 | Checksum SHA-256 dihitung dan diverifikasi | 🔲 |
| 5 | Restore wizard berfungsi dengan double confirmation | 🔲 |
| 6 | Retention policy menghapus backup lama otomatis | 🔲 |
| 7 | Notifikasi dikirim saat backup berhasil/gagal | 🔲 |
| 8 | Backup file bisa didownload | 🔲 |
| 9 | Filter dan search berfungsi di history table | 🔲 |
| 10 | Table menggunakan `WithCustomPagination` + `WithTableFilter` | 🔲 |
