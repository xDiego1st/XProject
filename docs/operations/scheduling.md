# Scheduling Operations & Cron Governance

## 1. Entry Point Cron Produksi
Jalankan satu entri cron sistem setiap menit:
```cron
* * * * * cd /path/to/xproject && php artisan schedule:run >> /dev/null 2>&1
```

Seluruh jadwal didaftarkan di `routes/console.php` (Laravel 13 native) dan tercatat otomatis eksekusinya ke `scheduled_task_logs` melalui listener `ScheduledTaskFinished` & `ScheduledTaskFailed` di `AppServiceProvider.php:97-118`.

---

## 2. Inventaris 10 Scheduled Tasks Aktif (`php artisan schedule:list`)

| Jadwal Cron | Perintah Artisan | Fungsi | Catatan Operasional |
| :--- | :--- | :--- | :--- |
| `* * * * *` | `scheduler-tasks:reconcile` | Rekonsiliasi tugas macet / PID mati & auto-retry | Inti Scheduler Task V.1.0 |
| `* * * * *` | `campaigns:dispatch` | Memicu kampanye notifikasi terjadwal | Aktif bila `EXT_CAMPAIGNS_ENABLED=true`, memakai `withoutOverlapping()` |
| `*/5 * * * *` | `db:monitor-snapshot` | Mengambil metrik snapshot DB (`db_monitor_snapshots`) | ~105.000 baris/tahun — **belum memiliki pruning!** |
| `0 0 * * *` | `model:prune` | Memangkas model `MassPrunable` | Hanya menjangkau `ScheduledTaskLog` (`app/Models/`); **melewatkan `WebAnalyticsVisit`** di `app/Extensions/`! |
| `0 0 * * *` | `sanctum:prune-expired --hours=24` | Menghapus token Sanctum kedaluwarsa > 24 jam | Efektif bila token memiliki `expires_at` |
| `0 0 * * *` | `telescope:prune --hours=48` | Menghapus entri Telescope > 48 jam | Hanya relevan bila Telescope diaktifkan |
| `0 0 * * *` | `audit:archive` | Mengarsipkan `system_audit_logs` melewati `AUDIT_RETENTION_DAYS` (180 hari) | Perhatian OOM (RAM ~4×) pada partisi besar |
| `0 2 * * *` | `backup:run` | Menjalankan backup terjadwal (`spatie/laravel-backup`) | Pastikan `BACKUP_ARCHIVE_PASSWORD` disetel & cek risiko `BACKUP_DISK=private` |
| `0 3 * * *` | `backup:clean` | Membersihkan backup lama sesuai kebijakan retensi | — |
| `0 2 1 * *` | `notifications:clean --days=60` | Membersihkan notifikasi lama > 60 hari | Bulanan tanggal 1 pukul 02:00 |

---

## 3. Keamanan Pemicu Manual (`SchedulerAllowlistService`)
Eksekusi manual dari `/system/scheduler-monitor` hanya mengizinkan ID `SHA-256("$signature|$expression")` yang terdaftar aktif di `$schedule->events()`, memerlukan **Sudo Mode (10 menit)**, memblokir mutlak `FORBIDDEN_COMMANDS` (`tinker`, `migrate:fresh`, `db:wipe`, `down`, `key:generate`, dll.), dan mencatat percobaan pelanggaran sebagai `scheduler.rce_blocked`.

---

## 4. Celah Penjadwalan yang Harus Ditambahkan (`P1`)
1. **Unscheduled Maintenance Commands:** `storage:purge-quarantine` (`PurgeQuarantineCommand`) dan `visitors:prune` (`PruneVisitorLogsCommand`) sudah ada tetapi **belum didaftarkan di `routes/console.php`**.
2. **PostgreSQL Monthly Audit Partition Creator:** Belum ada command/cron pembuat partisi `system_audit_logs_YYYY_MM` di awal/akhir bulan — wajib ditambahkan agar data tidak tumpah ke `system_audit_logs_default`.
3. **Pruning Tabel High-Growth:** Tambahkan `MassPrunable` (dan sertakan `--model=` path ekstensi di `model:prune`) untuk `DbMonitorSnapshot`, `DbSlowQueryLog`, `PasswordResetOtp`, `NotificationDelivery`, dan `ImportStagingRow`.

---

## 5. Dokumen Terkait
- [Queue & Background Jobs Mechanism](../mechanisms/queue-jobs.md)
- [Core Task Queue Module](../modules/core-task-queue/README.md)
- [Data Integrity Audit](../database/data-integrity.md)
