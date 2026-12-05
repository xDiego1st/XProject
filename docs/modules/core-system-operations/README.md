# Core Module — System Operations (Health, DB Monitor, Backup, Maintenance & Logs)

## 1. Tujuan Bisnis & Ruang Lingkup
Modul **Core System Operations** menyediakan fondasi observabilitas, pemeliharaan, dan pemulihan bencana bawaan untuk lingkungan enterprise: Health Probes (`/up`, `/up/ready`), Telemetri Host lintas-OS, Database Monitor multi-driver (PostgreSQL/MySQL/SQLite) dengan sandbox `EXPLAIN` aman, Backup terenkripsi AES-256 + CLI-only restore (`DEC-11`), Mode Pemeliharaan bertoken bypass, dan Log Tail Viewer terisolasi.

---

## 2. Komponen & Traceability Kode

| Subsistem | File Implementasi Aktual | Routes / Commands | Policy & Guard |
| :--- | :--- | :--- | :--- |
| **Health Probes & Host Telemetry** | `app/Http/Controllers/HealthCheckController.php`, `app/Platform/System/SystemHealthService.php` (proxy `Services/System/SystemHealthService.php`) | `GET /up` (0 I/O liveness), `GET /up/ready` (DB + Cache readiness, 200/503) | Public leak-safe JSON; UI di `/system/management` (`HealthPolicy`, `SystemManagementPolicy`) |
| **Database Monitor (Multi-Driver)** | `app/Platform/System/Database/{DatabaseMonitorService,PostgresInspectorDriver,MySqlInspectorDriver,SqliteInspectorDriver,DatabaseQueryAstValidator,DatabasePiiSanitizer,DbMonitorSnapshot,DbSlowQueryLog}.php`, `app/Livewire/System/DatabaseMonitor.php`, `TableDatabaseStatistics.php`, `DatabaseSnapshotCommand.php` | `GET /system/database-monitor`, `php artisan db:monitor-snapshot` (tiap 5 menit) | `DatabaseMonitorPolicy` (`system.database.view\|manage`) + 10m **Sudo Mode** untuk `killConnection` & `VACUUM` |
| **Backup Center & CLI Restore** | `app/Platform/System/Backup/{Backup,BackupService}.php` (alias `Models/Backup`, `Models/System/Backup`), `app/Livewire/System/BackupCenter.php`, `app/Console/Commands/BackupRestoreCommand.php`, `app/Jobs/Tracked/{BulkBackupDeleteJob,UploadBackupToCloudJob}.php`, `app/Jobs/System/BackupDatabaseJob.php`, `config/backup.php` | `GET /system/backup-center`, `php artisan platform:backup-restore <id> [--dry-run]`, `backup:run` (02:00), `backup:clean` (03:00) | `BackupPolicy` (`system.backup.view\|manage`) + Sudo Mode edit cloud + **CLI-only restore (`DEC-11`)** |
| **Maintenance Mode** | `app/Platform/System/MaintenanceService.php`, `app/Livewire/Platform/System/SystemManagementCenter.php` | `GET /system/management` | `MaintenancePolicy::manage` + 10m Sudo Mode (`SUDO_ALLOWED_METHODS` allowlist) + token bypass 48-hex |
| **Log Tail Viewer** | `app/Platform/System/LogTailViewerService.php`, `app/Livewire/Platform/System/LogViewer.php` | `GET /system/logs` | `SUPER-ADMIN` / `system.logs.view`; jailed `storage/logs/*.log`, max 256 KB / 1.000 baris, regex masking secret |

---

## 3. Kekuatan Teknis & Temuan Operasional

### Kekuatan Utama (Verified Hardened)
- **`DatabaseQueryAstValidator` & `DatabasePiiSanitizer`:** menghapus komentar SQL, memblokir stacked query (`;`), membatasi awalan `SELECT`/`WITH`, menolak dollar-quoting & 50+ kata kunci DDL/DML/volatile (`pg_sleep`, `copy`, `dblink`, `pg_read_file`), serta menjalankan `EXPLAIN` di dalam transaksi ber-rollback (`runInRollbackSandbox`).
- **`BackupRestoreCommand` (`DEC-11`):** menolak pemulihan dari web; memverifikasi checksum `SHA-256`, membuat *pre-restore safety snapshot*, dan mengeksekusi `psql`/`mysql`/`sqlite3` via `Process::env(['PGPASSWORD'/'MYSQL_PWD'])->run([...])` tanpa interpolasi shell.
- **`SystemHealthService`:** membaca metrik riil lintas Linux (`/proc/*`) & macOS (`sysctl`/`vm_stat`) tanpa angka dummy `rand()`.

### Temuan Bug & Risiko Terverifikasi
1. **Queue Name Mismatch (`app/Jobs/System/BackupDatabaseJob.php:26`):** mengirim ke antrean `'backup'` (tunggal), padahal worker prioritas standar `QueueRegistryService::PRIORITY_DEFAULTS` & `UploadBackupToCloudJob` memakai `'backups'` (jamak).
2. **Risiko Backup Rekursif (`config/backup.php:16,34,40-44`):** bila `BACKUP_DISK=private`, direktori output backup berada di dalam `files.include` (`storage/app/private`) sedangkan `files.exclude` hanya mengecualikan `storage/app/{name}`.
3. **Pertumbuhan Tabel Tak Terpangkas:** `db_monitor_snapshots` (diisi tiap 5 menit = ~105.000 baris/tahun) dan `db_slow_query_logs` **tidak mengimplementasikan `MassPrunable`**.
4. **Orphan Models & Broken Factory:** `Backup::logs()` masih merujuk ke model orphan `BackupLog` (tabel `backup_logs` sudah dihapus `2026_12_04_000001`), dan `BackupFactory` rusak karena `App\Platform\System\Backup\Backup` tidak `use HasFactory`.

---

## 4. Dokumen Terkait
- [Backup & Recovery Operations](../../operations/backup-recovery.md)
- [Monitoring & Diagnostics](../../operations/monitoring.md)
- [Scheduling Operations](../../operations/scheduling.md)
