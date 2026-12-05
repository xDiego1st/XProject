# Monitoring, Diagnostics & Incident Operations

## 1. Lapisan Observabilitas Bawaan xProject

| Lapisan | Endpoint / Perintah / UI | Mekanisme & Guard |
| :--- | :--- | :--- |
| **Liveness & Readiness Probes** | `GET /up` (0 I/O -> `200 {status: ok}`), `GET /up/ready` (DB `SELECT 1` + Cache read/write -> `200`/`503`) | `HealthCheckController` (`routes/web.php:252-253`); zero information leak (tanpa versi/DSN/stack trace). |
| **Host & System Telemetry** | `GET /system/management` (`SystemManagementCenter`) | `SystemHealthService`: pembacaan OS riil Linux `/proc/*` & macOS `sysctl`/`vm_stat`, kapasitas disk, konektivitas DB/cache/queue. |
| **Multi-Driver Database Monitor** | `GET /system/database-monitor`, `db:monitor-snapshot` (tiap 5 menit) | `DatabaseMonitorService` + 3 driver (`Postgres`, `MySql`, `Sqlite`), `DatabaseQueryAstValidator` (rollback EXPLAIN), `DatabasePiiSanitizer`, alert anomali otomatis ke `SUPER-ADMIN` bila pool > 85% atau deadlock > 0 (cooldown 240 menit). |
| **Queue & Scheduler Telemetry** | `/system/queue-monitor`, `/system/scheduler-monitor`, `GlobalSchedulerTaskDock` | `QueueRegistryService` (Redis `SCAN`), `AnomalyAlertService` (cooldown 15 menit pada stall/gagal), `scheduled_task_logs` (retensi 30 hari). |
| **Application Log Tail Viewer** | `GET /system/logs` (`LogViewer`) | `LogTailViewerService`: jailed `storage/logs/*.log`, batas tail 256 KB / 1.000 baris, regex masking kredensial/token/DSN, akses `SUPER-ADMIN` / `system.logs.view`. |
| **Unified Audit Integrity** | `GET /system/audit`, `php artisan audit:verify-integrity` | Verifikasi rantai `HMAC-SHA-256` & `X-Correlation-ID` pada 8 stream audit. |
| **CSP Violation Telemetry** | `POST /api/csp-violations` (`throttle:60,1`) | `CspViolationReportController`: truncate 2 KB, cache 24 jam (maks 25), catat ke `system_audit_logs`. |
| **Dev Profilers (Non-Prod)** | Laravel Telescope (`/telescope`, default `TELESCOPE_ENABLED=false`) & Debugbar (`APP_DEBUG=true`) | Telescope dibatasi gate `SUPER-ADMIN` / `system.diagnostics.telescope` + redaksi 11 param & 5 header. |

---

## 2. Target SLA Penanganan Insiden (Diserap dari Standar SOP Operasional)

| Prioritas | Definisi Insiden | Target Respons Awal | Target Mitigasi / Resolusi |
| :---: | :--- | :---: | :---: |
| **P1 — Critical** | Aplikasi down (`/up/ready` 503), kebocoran data/eskalasi privilege, korupsi database | `<= 15 menit` | `<= 2 jam` |
| **P2 — High** | Subsistem utama terganggu (queue macet, gagal backup harian, gagal OTP/notifikasi) | `<= 1 jam` | `<= 8 jam` |
| **P3 — Medium** | Degradasi performa, bug non-blocking, kegagalan parsial ekstensi opsional | `<= 4 jam` | `<= 2 hari kerja` |
| **P4 — Low** | Isu kosmetik UI, perbaikan minor, atau peningkatan dokumentasi | `<= 1 hari kerja` | Jadwal sprint berikutnya |

---

## 3. Kesenjangan Observabilitas untuk Produksi Skala Besar
- Belum tersedia ekspor metrik terstandar **OpenTelemetry / Prometheus** (`/metrics`) maupun *structured JSON logging* siap serap ELK/Loki/Datadog (saat ini default `config/logging.php` adalah file teks `daily`).
- Belum ada integrasi *external alerting webhook* (Slack/PagerDuty/Teams) dari `AnomalyAlertService` (baru mengirim notifikasi internal ke `SUPER-ADMIN`).

---

## 4. Dokumen Terkait
- [Core System Operations Module](../modules/core-system-operations/README.md)
- [Logging & Audit Mechanism](../mechanisms/logging-audit.md)
- [Feature Proposals (Monitoring & Ops)](../roadmap/feature-proposals.md)
