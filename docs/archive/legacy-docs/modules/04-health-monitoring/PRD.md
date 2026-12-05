# Health Monitoring — Module PRD

## Module 04: Health Monitoring

> **Priority**: P0 (Critical) | **Sprint**: 5.1 | **Effort**: 5 days
> **Role Access**: SUPER-ADMIN (Level 8), ADMIN (view-only)

---

## 1. Overview

Health Monitoring menyediakan real-time monitoring untuk semua komponen infrastruktur SURVEYOR: server resources (CPU, RAM, Disk), application services (PostgreSQL, Redis, Nginx, Queue Workers), dan application metrics (response time, error rate).

## 2. Key Features

| Feature | Priority | Description |
|---------|----------|-------------|
| Server Metrics | Must | CPU, RAM, Disk real-time (wire:poll.5s) |
| Service Status | Must | PostgreSQL, Redis, Nginx, Supervisor, Cron |
| Application Metrics | Must | Response time P50/P95/P99, error rate |
| Uptime Tracking | Must | Calculate dan display uptime percentage |
| Historical Charts | Should | 24h, 7d, 30d trend charts |
| SSL Monitor | Should | Certificate expiration countdown |
| Auto-refresh | Must | wire:poll setiap 5-10 detik |
| Alert System | Must | Trigger notification berdasarkan threshold |

## 3. Metrics Collection

```php
class SystemHealthService
{
    public function getServerMetrics(): array
    {
        return [
            'cpu' => $this->getCpuUsage(),      // sys_getloadavg() atau /proc/stat
            'ram' => $this->getRamUsage(),       // memory_get_usage() + free command
            'disk' => $this->getDiskUsage(),     // disk_free_space() / disk_total_space()
            'uptime' => $this->getUptime(),      // uptime command
        ];
    }

    public function getServiceStatus(): array
    {
        return [
            'postgresql' => $this->checkPostgres(), // DB::connection()->getPdo()
            'redis' => $this->checkRedis(),          // Redis::ping()
            'nginx' => $this->checkNginx(),          // Process check
            'queue' => $this->checkQueueWorkers(),   // Supervisor status
            'cron' => $this->checkCron(),            // Last schedule run
        ];
    }
}
```

## 4. UI Layout

```
┌──── SERVER METRICS ──────────────────────────────────────┐
│  CPU [████████░░] 78%   RAM [██████░░░░] 62%             │
│  DISK [████░░░░░░] 45%  UPTIME: 23 days 5 hours         │
└──────────────────────────────────────────────────────────┘

┌──── SERVICE STATUS ──────────────────────────────────────┐
│  🟢 PostgreSQL  │  🟢 Redis  │  🟢 Nginx  │  🟡 Queue  │
│  🟢 Supervisor  │  🟢 Cron   │  🟢 SSL    │  🟢 Mail   │
└──────────────────────────────────────────────────────────┘

┌──── HISTORICAL CHART (24h) ─────────────────────────────┐
│  [CPU/RAM/Disk line chart with sparklines]               │
└──────────────────────────────────────────────────────────┘
```

## 5. Acceptance Criteria

| # | Kriteria |
|---|---------|
| 1 | CPU, RAM, Disk usage ditampilkan real-time |
| 2 | Semua service status terdeteksi (green/yellow/red) |
| 3 | Auto-refresh berfungsi tanpa manual reload |
| 4 | Alert threshold memicu notifikasi |
| 5 | Historical data tersedia minimal 24 jam |
