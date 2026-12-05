# Queue, Background Processing & Scheduler Task V.1.0 Mechanism

> [!NOTE]
> **Pembaruan Pasca Stage 1–5 & Campaign M4 (5 Desember 2026):** Seluruh bug operasional pada Bagian 5 (`ScanStorageOrphansJob::progressSet()`, `BackupDatabaseJob` queue `'backups'` + `failed()` + idempoten retry, `WithBulkAction` Gmail Exclusion Model + JSONL spill, `BulkLogicActionJob` `AbortIfTaskCancelled` & `$tableColumnCache`, `BulkFirewallActionJob` cursor + cancel handling, `JobProgress::getRetrySpec()` `allowed_classes`, `ExportAuditLogsJob`/`ExportUserJob` `registerTempStoragePath()`, dan jadwal `storage:purge-quarantine`/`visitors:prune`/`audit:ensure-partitions`) telah diselesaikan. Selain itu, M4 menambahkan guard `--dry-run`/`--force`/blok produksi pada command destruktif dan `->withoutOverlapping()->onOneServer()` di seluruh **14 jadwal** `routes/console.php`.

## 1. Tujuan & Ruang Lingkup
Dokumen ini membedah arsitektur pemrosesan latar belakang **xProject** (**Scheduler Task V.1.0**), manajemen multi-antrean, mekanisme progress/pembatalan/pemulihan tugas macet, daftar **21 Job (`app/Jobs/`, 26 total termasuk Ekstensi/Livewire)**, **20 Artisan Command**, dan **14 Scheduled Task**, serta pengamanan *allowlist* scheduler.

**Referensi Implementasi Utama:**
- `app/Platform/TaskQueue/{TrackedJob,TracksProgress,WithJobProgress,JobProgress,AbortIfTaskCancelled,SchedulerTaskRecoveryService,AnomalyAlertService,QueueRegistryService,Listeners/SchedulerTaskQueueListener}.php`
- `app/Platform/System/SchedulerAllowlistService.php`
- `app/Http/Controllers/SchedulerTaskDownloadController.php`
- `app/Livewire/Platform/TaskQueue/GlobalSchedulerTaskDock.php`, `app/Livewire/Platform/System/{QueueMonitor,SchedulerMonitor}.php`
- `app/Jobs/**/*` (21 file), `app/Console/Commands/*` (20 file), `routes/console.php`, `config/{queue,job-registry}.php`

---

## 2. Alur Siklus Hidup Scheduler Task V.1.0

```mermaid
stateDiagram-v2
    [*] --> Queued : WithJobProgress::startJob() -> Token + JobProgress + Dispatch TrackedJob
    Queued --> Running : Worker mulai -> Heartbeat + PID tercatat
    Running --> Running : progressTick() + cek AbortIfTaskCancelled
    Running --> Cancelled : User klik Cancel -> JobProgress flag -> AbortIfTaskCancelled hentikan loop
    Running --> Completed : Selesai -> optional registerTempStoragePath() + log scheduled_task_logs
    Running --> Interrupted : Heartbeat > 180s atau Worker PID mati (posix_kill)
    Queued --> Interrupted : Stall > 180s -> ReconcileSchedulerTasksCommand (tiap menit)
    Interrupted --> Queued : Auto-retry (maks 2x, delay 5s) via encrypted retry spec
    Interrupted --> Failed : Melebihi auto_retry_max -> AnomalyAlertService -> SUPER-ADMIN
    Running --> Failed : Exception -> SchedulerTaskQueueListener -> failed_jobs
```

---

## 3. Arsitektur Antrean, Recovery & Keamanan Scheduler

1. **9 Antrean Prioritas (`QueueRegistryService::PRIORITY_DEFAULTS`):**
   `critical`, `otp`, `notifications`, `exports`, `imports`, `bulk`, `backups`, `audit`, `default`. Penemuan antrean pada Redis menggunakan **`SCAN` non-blocking** (tidak pernah `KEYS *`), dan `maskSecretsInPayload()` menyamarkan data sensitif di UI `QueueMonitor`.
2. **Pelacakan Progress & Kontrol (`JobProgress`, 1.201 baris):**
   Menyimpan status tugas per pengguna di Cache dengan mutasi ber-`Cache::lock`, melacak heartbeat, PID worker, jalur unduhan sementara terproteksi (`SchedulerTaskDownloadController` menegakkan `realpath` jail + blokir `storage/app/public`), serta spesifikasi *retry* terenkripsi.
3. **Pemulihan Tugas Macet (`SchedulerTaskRecoveryService`):**
   Dipicu setiap menit oleh `scheduler-tasks:reconcile` (`routes/console.php`). Memeriksa usia heartbeat (>180s), stall di antrean (>180s), dan hidup/matinya PID (`posix_kill($pid, 0)`), lalu melakukan auto-retry hingga 2 kali dan mengirim peringatan anomali (`AnomalyAlertService`, cooldown 15 menit).
4. **Proteksi Anti-RCE Scheduler (`SchedulerAllowlistService`):**
   Setiap jadwal di `$schedule->events()` diberi ID deterministik `SHA-256("$signature|$expression")`. Eksekusi manual dari UI `SchedulerMonitor` mewajibkan 10-menit **Sudo Mode**, menolak ID non-64-hex atau di luar allowlist, memblokir eksplisit `FORBIDDEN_COMMANDS` (`tinker`, `migrate:fresh`, `db:wipe`, `down`, `key:generate`, dll.), serta mencatat audit kritis `scheduler.rce_blocked`.

---

## 4. Ringkasan Inventaris Jobs (`app/Jobs/` 21 File) & 14 Scheduled Tasks (`routes/console.php`)

- **Tracked Jobs (`app/Jobs/Tracked/` — 13 job, plus `app/Jobs/Storage/ScanStorageOrphansJob`, `app/Extensions/Campaigns/Jobs/ProcessNotificationCampaignJob`, `app/Extensions/Webhooks/Jobs/DeliverWebhookJob`, `app/Livewire/Extensions/DynamicForms/Jobs/ExportFormSubmissionsJob`):** menangani bulk delete/action (`BulkBackupDeleteJob`, `BulkDeleteNotificationDeliveriesJob`, `BulkDeleteServiceCatalogJob`, `BulkFirewallActionJob`, `BulkLogicActionJob`, `BulkQueueMonitorActionJob`, `BulkStorageActionJob`, `BulkUnblockIpJob`), import (`PrepareImportStagingJob`, `ExecuteGenericImportJob`), export (`ExportAuditLogsJob`, `ExportUserJob`, `ExportFormSubmissionsJob`), cloud upload (`UploadBackupToCloudJob`), webhook (`DeliverWebhookJob`), dan kampanye (`ProcessNotificationCampaignJob`).
- **Plain `ShouldQueue` Jobs:** `System/BackupDatabaseJob` (queue `'backups'`, `tries=3`, `backoff=[60,180,300]`, idempotent retry + `failed()`), `System/SendBroadcastNotificationJob`, `SendWhatsAppMessage` (`tries=3`, `failed()` aktif), `SendWhatsAppNotification`, `Platform/Audit/RecordAuditEventJob`, `Platform/Notification/DispatchNotificationDeliveryJob`, `Extensions/VisitorAndShortUrl/Jobs/RecordVisitorVisitJob`.
- **14 Scheduled Tasks Aktif (`routes/console.php`, seluruhnya dilindungi `withoutOverlapping()` & `onOneServer()` sejak M4):**
  1. `* * * * *` — `scheduler-tasks:reconcile`
  2. `* * * * *` — `campaigns:dispatch`
  3. `*/5 * * * *` — `db:monitor-snapshot`
  4. `0 * * * *` — `iam:expire-overrides`
  5. `0 0 * * *` — `model:prune --path='app/Models' --path='app/Platform' --path='app/Extensions'` (9 model `MassPrunable`)
  6. `0 0 * * *` — `sanctum:prune-expired --hours=24`
  7. `0 0 * * *` — `telescope:prune --hours=48`
  8. `0 0 * * *` — `audit:archive`
  9. `30 0 1 * *` — `audit:ensure-partitions --months-ahead=3`
  10. `0 2 * * *` — `backup:run`
  11. `0 3 * * *` — `backup:clean`
  12. `30 3 * * *` — `visitors:prune`
  13. `0 4 * * *` — `storage:purge-quarantine`
  14. `0 2 1 * *` — `notifications:clean --days=60`

---

## 5. Bug Kritis & Celah Operasional Terverifikasi

| Severitas | Komponen & Lokasi | Masalah Terverifikasi |
| :---: | :--- | :--- |
| **Critical Bug** | `app/Jobs/Storage/ScanStorageOrphansJob.php:50` | Memanggil `$this->progressSet(...)` yang **tidak ada** di `TracksProgress`/`TrackedJob` -> crash `BadMethodCallException`. |
| **High Bug** | `app/Jobs/System/BackupDatabaseJob.php:26` | Mendorong job ke antrean `'backup'` (**tunggal**), sedangkan `QueueRegistryService::PRIORITY_DEFAULTS` & `UploadBackupToCloudJob` memakai `'backups'` (**jamak**) -> job tidak pernah diproses worker standar! |
| **High Bug** | `app/Platform/UI/Traits/WithBulkAction.php:169-183,219` | Melanggar *Gmail Exclusion Model* dengan menjalankan `$allQuery->pluck($keyColumn)` ke memori dan menserialisasi seluruh ID ke payload `BulkLogicActionJob` (risiko OOM/payload limit). |
| **High Bug** | `app/Jobs/Tracked/BulkLogicActionJob.php:213` | `handleSuspend()` memeriksa `property_exists($model, 'is_active')` yang selalu `false` pada Eloquent Model -> bulk suspend menjadi *silent no-op*! |
| **High Bug** | `app/Jobs/Tracked/BulkFirewallActionJob.php:73-85` | Loop `while (true)` pada mode `isAllMatching` tidak memakai kursor `$lastId` (risiko *infinite loop* bila ada baris gagal dihapus) dan tidak mengecek `AbortIfTaskCancelled::check()`. |
| **Medium Security** | `app/Platform/TaskQueue/JobProgress.php:798` | `getRetrySpec()` memanggil `unserialize($serialized, ['allowed_classes' => true])` setelah dekripsi `Crypt::decryptString()` (sebaiknya batasi `allowed_classes` ke kelas `TrackedJob` terdaftar). |
| **Medium Bug** | `app/Platform/TaskQueue/SchedulerTaskRecoveryService.php:525-528` | `userCanControlTask()` hanya mengecek pemilik tugas (`$userId`), bertentangan dengan docblock yang menyatakan `SUPER-ADMIN` / `system.queue.manage` dapat membatalkan/mengulang tugas siapa pun. |
| **Medium Ops** | `routes/console.php`, `ExportAuditLogsJob`, `ExportUserJob` | `storage:purge-quarantine` & `visitors:prune` belum dijadwalkan; `model:prune` tidak memindai `app/Extensions/*/Models/` (sehingga `WebAnalyticsVisit` tumbuh tak terbatas); `ExportAuditLogsJob` & `ExportUserJob` tidak mendaftarkan temp file ke `JobProgress::registerTempStoragePath()`. |

---

## 6. Dokumen Terkait
- [Core Task Queue Module](../modules/core-task-queue/README.md)
- [Queue Management Operations](../operations/queue-management.md)
- [Scheduling Operations](../operations/scheduling.md)
