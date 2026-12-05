# Core Module — Task Queue (Scheduler Task V.1.0)

## 1. Tujuan Bisnis & Ruang Lingkup
**Core Task Queue** mengimplementasikan standar **Scheduler Task V.1.0** xProject: eksekusi asinkron seluruh aksi massal, ekspor, impor, upload cloud, dan pemindaian di latar belakang tanpa memblokir HTTP request Livewire, lengkap dengan pelacakan progres real-time, pembatalan kooperatif, pemulihan tugas macet otomatis, *global floating dock*, serta monitor antrean & scheduler anti-RCE.

---

## 2. Komponen & Traceability Kode

| Lapisan | File Implementasi Aktual |
| :--- | :--- |
| **Platform TaskQueue Core** | `app/Platform/TaskQueue/{TrackedJob,TracksProgress,WithJobProgress,JobProgress,AbortIfTaskCancelled,SchedulerTaskRecoveryService,AnomalyAlertService,QueueRegistryService,Events/SchedulerTaskInterrupted,Listeners/SchedulerTaskQueueListener}.php` *(plus alias `SchedulerTaskInterrupted.php`)* |
| **Scheduler Allowlist** | `app/Platform/System/SchedulerAllowlistService.php` |
| **Download Controller** | `app/Http/Controllers/SchedulerTaskDownloadController.php` (`GET /scheduler-tasks/download/{token}` & `/internal/scheduler-tasks/{token}/download`) |
| **Livewire UI & Services** | `app/Livewire/Platform/TaskQueue/GlobalSchedulerTaskDock.php`, `app/Livewire/Platform/System/{QueueMonitor,SchedulerMonitor}.php`, `app/Services/System/QueueMonitorService.php` *(plus proxies di `app/Livewire/System/*` & `app/Services/Queue/*`)* |
| **Model & Tables** | `App\Models\ScheduledTaskLog` (`scheduled_task_logs`, `MassPrunable` 30 hari), `jobs`, `job_batches`, `failed_jobs` |
| **Policies & Config** | `QueueMonitorPolicy`, `SchedulerMonitorPolicy`, `ScheduledTaskLogPolicy`; `config/{queue,job-registry}.php` |

---

## 3. Kapabilitas Utama & Kondisi Aktual

1. **Global Task Dock (`GlobalSchedulerTaskDock`)**: dirender dalam `@persist('scheduler-task-dock')` di `layouts/base.blade.php`, polling `#[Renderless] fetchTasksJson()` tiap 2 detik hanya saat ada tugas berjalan, mendukung cancel, retry, dismiss, dan tombol unduh hasil. *(Catatan performa: `mount()` menyetel `$readyToLoad = true` & langsung query cache pada setiap render awal.)*
2. **Queue Monitor (`/system/queue-monitor`)**: penemuan antrean berbasis Redis `SCAN` non-blocking, pemantauan 9 antrean prioritas, inspeksi payload ter-masking (`maskSecretsInPayload()`), serta bulk retry/delete `failed_jobs` via `BulkQueueMonitorActionJob`.
3. **Scheduler Monitor (`/system/scheduler-monitor`)**: menampilkan 10 jadwal aktif `routes/console.php`, riwayat eksekusi `scheduled_task_logs`, dan pemicu manual terlindungi **Sudo Mode (10m)** + **`SchedulerAllowlistService`** (SHA-256 ID deterministik & blokir `FORBIDDEN_COMMANDS`).
4. **Reconciliation & Recovery (`scheduler-tasks:reconcile`, tiap menit)**: mendeteksi heartbeat basi (>180s), stall antrean (>180s), dan PID worker mati (`posix_kill`), lalu auto-retry maksimal 2× sebelum mengirim `AnomalyAlertService` ke `SUPER-ADMIN`.

---

## 4. Defect Terverifikasi yang Wajib Diperbaiki
- **`ScanStorageOrphansJob.php:50`:** memanggil method tak eksis `$this->progressSet(...)` -> `BadMethodCallException`.
- **`WithBulkAction.php:169-183,205-210,357`:** (a) melanggar Gmail Exclusion Model dengan `$allQuery->pluck($keyColumn)` ke RAM; (b) otorisasi bulk fail-**open** (`auth()->check()`) dan melewati cek per-record jika `> 200` baris.
- **`BulkLogicActionJob.php:213`:** `property_exists($model, 'is_active')` selalu `false` pada Eloquent -> suspend no-op.
- **`BulkFirewallActionJob.php:73-85`:** `while (true)` tanpa kursor `$lastId` & tanpa `AbortIfTaskCancelled::check()`.
- **`SchedulerTaskRecoveryService.php:525-528`:** `userCanControlTask()` menolak `SUPER-ADMIN` / `system.queue.manage` mengontrol tugas pengguna lain meski docblock mengizinkannya.
- **`JobProgress.php:798`:** `unserialize(..., ['allowed_classes' => true])` sebaiknya dibatasi ke allowlist kelas `TrackedJob`.

---

## 5. Dokumen Terkait
- [Queue & Background Jobs Mechanism](../../mechanisms/queue-jobs.md)
- [Queue Management Operations](../../operations/queue-management.md)
- [Scheduling Operations](../../operations/scheduling.md)
