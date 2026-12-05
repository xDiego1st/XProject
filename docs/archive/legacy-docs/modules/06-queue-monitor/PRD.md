# Queue Monitor — Module PRD

## Module 06: Queue Monitor

> **Priority**: P0 | **Sprint**: 5.3 | **Effort**: 5 days
> **Role Access**: SUPER-ADMIN (full), ADMIN (view-only)

---

## 1. Overview

Queue Monitor menyediakan dashboard untuk monitoring dan manajemen Redis-based queue yang digunakan SURVEYOR untuk background jobs (backup, bulk actions, notifications, anomaly detection).

## 2. Key Features

| Feature | Priority | Description |
|---------|----------|-------------|
| Queue Dashboard | Must | Pending, processing, completed, failed counts per queue |
| Failed Jobs List | Must | Table list dengan error detail, stacktrace |
| Retry Failed Jobs | Must | Individual retry atau bulk retry |
| Delete Failed Jobs | Must | Individual atau bulk delete |
| Worker Status | Must | Supervisor queue worker status |
| Throughput Metrics | Should | Jobs processed per minute |
| Job Type Breakdown | Should | Distribution by job class |
| Backlog Alert | Must | Alert saat pending > threshold |

## 3. Implementation

```php
class QueueMonitor extends Component
{
    use WithCustomPagination, WithTableFilter;

    // Failed jobs table with filters
    protected function filterDefinitions(): array
    {
        return [
            'filter_queue' => ['field' => 'queue', 'operator' => 'exact'],
            'filter_exception' => ['field' => 'exception', 'operator' => 'like'],
        ];
    }

    public function filterFields(): array
    {
        return [
            ['key' => 'filter_queue', 'label' => 'Queue', 'type' => 'select', ...],
            ['key' => 'filter_exception', 'label' => 'Error', 'type' => 'text', ...],
        ];
    }
}
```

## 4. Queues to Monitor

| Queue | Jobs | Priority |
|-------|------|----------|
| default | General jobs | Normal |
| backups | BackupDatabaseJob | High |
| notifications | SendWhatsAppMessage | Normal |
| bulk | BulkLogicActionJob | Normal |
| anomaly | DetectSurveyAnomalyJob | Low |

## 5. Acceptance Criteria

| # | Kriteria |
|---|---------|
| 1 | Dashboard menampilkan status semua queue |
| 2 | Failed jobs viewable dengan error detail |
| 3 | Retry dan delete berfungsi |
| 4 | Worker status terdeteksi |
| 5 | Alert saat backlog tinggi |
