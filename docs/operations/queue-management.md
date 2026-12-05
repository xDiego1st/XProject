# Queue Management Operations

## 1. Arsitektur Multi-Queue (`QueueRegistryService`)
Konfigurasi dasar antrean berada di `config/queue.php` (`failed.driver = 'database-uuids'`) dan `config/job-registry.php`. `App\Platform\TaskQueue\QueueRegistryService::PRIORITY_DEFAULTS` menetapkan **9 antrean berprioritas**:

```text
critical > otp > notifications > exports > imports > bulk > backups > audit > default
```

### Perintah Worker Produksi yang Direkomendasikan (Supervisor / Systemd)
```bash
# Worker 1: Jalur latensi rendah (OTP, notifikasi, audit)
php artisan queue:work --queue=critical,otp,notifications,audit,default --sleep=1 --tries=3 --timeout=120

# Worker 2: Jalur kerja berat & asinkron (bulk, import, export, backup)
# Catatan sementara: sertakan 'backup' (tunggal) sampai bug BackupDatabaseJob.php:26 diperbaiki ke 'backups'!
php artisan queue:work --queue=imports,exports,bulk,backups,backup --sleep=2 --tries=3 --timeout=600 --memory=512
```

---

## 2. Monitoring, Recovery & Retensi
- **UI Monitor:** `/system/queue-monitor` (`QueueMonitor`) memakai Redis `SCAN` non-blocking, menyamarkan secret pada payload (`maskSecretsInPayload`), dan mendukung bulk retry/delete `failed_jobs` (`BulkQueueMonitorActionJob`).
- **Stuck-Task Recovery:** `php artisan scheduler-tasks:reconcile` berjalan tiap menit via cron, mendeteksi heartbeat >180s / stall >180s / worker PID mati (`posix_kill`), lalu auto-retry maksimal 2× (`queue.auto_retry_max`) sebelum memicu `AnomalyAlertService` ke `SUPER-ADMIN`.
- **Shutdown Aman:** Selalu jalankan `php artisan queue:restart` setelah deployment agar worker menyelesaikan job aktif dengan bersih sebelum mati.

---

## 3. Catatan Risiko Operasional Antrean Terverifikasi
1. **Mismatch Antrean `BackupDatabaseJob.php:26`:** Menggunakan `'backup'` (tunggal) alih-alih `'backups'` (jamak) -> wajib diperbaiki atau disertakan sementara di `--queue`.
2. **Dead Notification Retry (`NotificationOrchestrator.php:244-264`):** Kegagalan sementara pengiriman Mail/WAKU tidak masuk `failed_jobs` / backoff karena exception ditelan sebelum keluar dari `DispatchNotificationDeliveryJob`.
3. **Audit Chain Lock Contention (`RecordAuditEventJob.php`):** Pastikan driver `cache` produksi memakai Redis (mendukung `Cache::lock` atomik); jangan jalankan banyak worker `audit` paralel tanpa perbaikan handling `LockTimeoutException`.
4. **Temp Export Cleanup:** `ExportAuditLogsJob` dan `ExportUserJob` belum mendaftarkan berkas sementara ke `JobProgress::registerTempStoragePath()`, sehingga `storage/app/private/exports/` perlu dipantau kapasitasnya sampai diperbaiki.

---

## 4. Dokumen Terkait
- [Queue & Background Jobs Mechanism](../mechanisms/queue-jobs.md)
- [Scheduling Operations](scheduling.md)
- [Monitoring & Diagnostics](monitoring.md)
