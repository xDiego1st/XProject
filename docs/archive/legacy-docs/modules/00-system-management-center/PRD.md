# System Management Center — Module PRD

## Module 00: System Management Center

> **Priority**: P0 (Critical) | **Sprint**: 5.1 | **Effort**: 5 days  
> **Role Access**: SUPER-ADMIN (Level 8)

---

## 1. Overview

System Management Center adalah **hub utama** untuk semua modul manajemen sistem. Modul ini menyediakan dashboard terpusat yang memberikan overview real-time tentang kesehatan dan status seluruh komponen sistem SURVEYOR.

### 1.1 Problem Statement
SUPER-ADMIN saat ini tidak memiliki satu tempat untuk melihat status keseluruhan sistem. Untuk memeriksa kesehatan database, queue, storage, dan layanan lainnya, admin harus login ke server via SSH — tidak efisien dan tidak user-friendly.

### 1.2 Solution
Dashboard web-based yang menampilkan semua metrik penting dalam satu halaman, dengan quick actions untuk operasi umum, dan alert system untuk masalah kritis.

---

## 2. User Stories

| ID | Story | Priority | Acceptance Criteria |
|----|-------|----------|-------------------|
| US-00.1 | Sebagai SUPER-ADMIN, saya ingin melihat overview kesehatan seluruh sistem di satu halaman | Must | Dashboard menampilkan status semua komponen |
| US-00.2 | Sebagai SUPER-ADMIN, saya ingin melakukan quick actions (clear cache, restart queue) tanpa SSH | Must | Quick action panel dengan konfirmasi |
| US-00.3 | Sebagai SUPER-ADMIN, saya ingin melihat alert jika ada masalah kritis | Must | Alert panel dengan severity level |
| US-00.4 | Sebagai SUPER-ADMIN, saya ingin melihat informasi environment (Laravel version, PHP version, dll) | Should | Environment info card |
| US-00.5 | Sebagai SUPER-ADMIN, saya ingin navigasi cepat ke modul management yang saya butuhkan | Must | Quick navigation cards |
| US-00.6 | Sebagai SUPER-ADMIN, saya ingin melihat log aktivitas terbaru | Should | Recent activity feed |

---

## 3. Functional Requirements

### 3.1 System Health Cards

```
┌──────────────────────────────────────────────────────────────┐
│                 SYSTEM MANAGEMENT CENTER                     │
├──────────────────────────────────────────────────────────────┤
│                                                               │
│  ┌─────────────┐ ┌─────────────┐ ┌─────────────┐ ┌────────┐│
│  │  PostgreSQL  │ │    Redis    │ │   Queue     │ │  Nginx ││
│  │   🟢 OK     │ │   🟢 OK    │ │  🟡 3 pend  │ │  🟢 OK ││
│  │  Conn: 15   │ │  Mem: 128M │ │  Failed: 0  │ │  Up: 7d││
│  └─────────────┘ └─────────────┘ └─────────────┘ └────────┘│
│                                                               │
│  ┌─────────────┐ ┌─────────────┐ ┌─────────────┐ ┌────────┐│
│  │   Storage   │ │   Backup    │ │   Server    │ │  SSL   ││
│  │  🟢 45% used│ │  🟢 Latest  │ │  CPU: 35%   │ │ 🟢 89d ││
│  │  120/250 GB │ │  2h ago     │ │  RAM: 62%   │ │ Valid  ││
│  └─────────────┘ └─────────────┘ └─────────────┘ └────────┘│
│                                                               │
├──────────────────────────────────────────────────────────────┤
│  QUICK ACTIONS                                                │
│  ┌──────────┐ ┌──────────┐ ┌──────────┐ ┌──────────┐       │
│  │  Clear   │ │ Restart  │ │  Refresh │ │  Trigger │       │
│  │  Cache   │ │  Queue   │ │   MV     │ │  Backup  │       │
│  └──────────┘ └──────────┘ └──────────┘ └──────────┘       │
│                                                               │
├──────────────────────────────────────────────────────────────┤
│  ACTIVE ALERTS                                                │
│  🟡 Queue backlog meningkat: 3 jobs pending > 5 menit        │
│  🟢 Backup terakhir berhasil: 26 Jun 2026 14:00             │
│                                                               │
├──────────────────────────────────────────────────────────────┤
│  MODULE NAVIGATION                                            │
│  [Backup] [Storage] [Health] [DB] [Queue] [Scheduler]       │
│  [Security] [Audit] [Notification] [Maintenance] [Settings] │
│                                                               │
└──────────────────────────────────────────────────────────────┘
```

### 3.2 Quick Actions

| Action | Command | Confirmation | Timeout |
|--------|---------|-------------|---------|
| Clear All Cache | `artisan cache:clear + config:clear + route:clear + view:clear` | Yes (SweetAlert) | 10s |
| Restart Queue Workers | `artisan queue:restart` | Yes | 5s |
| Refresh Materialized Views | `REFRESH MATERIALIZED VIEW CONCURRENTLY ...` | Yes | 30s |
| Trigger Manual Backup | Dispatch `BackupDatabaseJob` | Yes | - (async) |
| Run Scheduled Tasks | `artisan schedule:run` | Yes | 60s |
| Toggle Maintenance Mode | `artisan down/up` | Yes (double confirm) | 5s |

### 3.3 Environment Information

| Info | Source |
|------|--------|
| App Name | `config('app.name')` |
| App Environment | `config('app.env')` |
| Laravel Version | `app()->version()` |
| PHP Version | `PHP_VERSION` |
| Livewire Version | `Livewire::VERSION` |
| Database Driver | `config('database.default')` |
| Cache Driver | `config('cache.default')` |
| Queue Driver | `config('queue.default')` |
| Session Driver | `config('session.driver')` |
| Server OS | `php_uname()` |
| Server IP | `request()->server('SERVER_ADDR')` |
| Uptime | `uptime` command |

---

## 4. Implementation

### 4.1 Component Structure

```
app/
├── Livewire/
│   └── System/
│       ├── SystemManagementCenter.php     ← Main dashboard component
│       ├── Partials/
│       │   ├── HealthCard.php             ← Individual health card
│       │   ├── QuickActionPanel.php        ← Quick actions
│       │   ├── AlertPanel.php              ← Alert list
│       │   └── EnvironmentInfo.php         ← Env info display
│       └── ...other system modules...
├── Services/
│   └── System/
│       ├── SystemHealthService.php         ← Health check logic
│       ├── SystemInfoService.php           ← Environment info
│       └── SystemActionService.php         ← Quick action executor
└── ...

resources/views/livewire/system/
├── system-management-center.blade.php
└── partials/
    ├── health-card.blade.php
    ├── quick-action-panel.blade.php
    ├── alert-panel.blade.php
    └── environment-info.blade.php
```

### 4.2 Livewire Component Pattern

```php
<?php
namespace App\Livewire\System;

use App\Services\System\SystemHealthService;
use App\Services\System\SystemInfoService;
use App\Traits\WithCustomPagination;
use Livewire\Component;

class SystemManagementCenter extends Component
{
    use WithCustomPagination; // Untuk table lists dalam module

    public array $healthStatus = [];
    public array $alerts = [];
    public array $envInfo = [];
    
    public function mount()
    {
        $this->authorize('viewAny', \App\Models\SystemManagement::class);
        $this->loadHealthStatus();
        $this->loadAlerts();
        $this->loadEnvironmentInfo();
    }

    public function loadHealthStatus()
    {
        $service = app(SystemHealthService::class);
        $this->healthStatus = [
            'database'  => $service->checkDatabase(),
            'redis'     => $service->checkRedis(),
            'queue'     => $service->checkQueue(),
            'storage'   => $service->checkStorage(),
            'backup'    => $service->checkLastBackup(),
            'server'    => $service->checkServer(),
            'ssl'       => $service->checkSSL(),
            'nginx'     => $service->checkNginx(),
        ];
    }

    // Quick Actions with SweetAlert confirmation
    public function clearCache()
    {
        $this->alertEvent(
            'warning',
            'Clear All Cache?',
            'Ini akan menghapus semua cache aplikasi.',
            'confirmClearCache',
            []
        );
    }

    #[On('confirmClearCache')]
    public function executeClearCache()
    {
        Artisan::call('cache:clear');
        Artisan::call('config:clear');
        Artisan::call('route:clear');
        Artisan::call('view:clear');
        
        $this->alertMessage('success', 'Cache Cleared', 'Semua cache telah dihapus.');
        $this->loadHealthStatus();
    }

    public function render()
    {
        return view('livewire.system.system-management-center')
            ->layout('layouts.base')
            ->layoutData(['title' => 'System Management Center']);
    }
}
```

### 4.3 Table Pattern (Mengikuti TableUserList)

Setiap modul yang memiliki table list HARUS menggunakan pola berikut:

```php
// ✅ WAJIB: Menggunakan trait standar
use WithCustomPagination, WithTableFilter;

// ✅ WAJIB: Implementasi filterDefinitions()
protected function filterDefinitions(): array
{
    return [
        'filter_status' => ['field' => 'status', 'operator' => 'exact'],
        'filter_type'   => ['field' => 'type', 'operator' => 'exact'],
        'filter_date'   => [
            'type' => 'callback',
            'callback' => function ($query, $value) {
                $query->whereDate('created_at', $value);
            },
        ],
    ];
}

// ✅ WAJIB: Implementasi filterFields() untuk Filter Panel UI
public function filterFields(): array
{
    return [
        [
            'key' => 'filter_status',
            'label' => 'Status',
            'type' => 'select',
            'options' => 'statusOptions',
            'placeholder' => 'Semua Status',
            'col' => 'col-md-3 col-sm-6',
        ],
        // ... more fields
    ];
}
```

---

## 5. Sidebar Configuration

```php
// Tambahkan di config/sidebar.php

[
    'heading' => 'System Management',
],
[
    'label' => 'System Center',
    'icon' => 'ni ni-setting',
    'route' => 'system.overview',
    'min_role_level' => 8, // SUPER-ADMIN only
    'children' => [
        [
            'label' => 'System Overview',
            'icon' => 'ni ni-dashboard',
            'route' => 'system.overview',
            'min_role_level' => 8,
            'desc' => 'Dashboard Status Sistem',
            'desc_color' => 'primary',
        ],
        // ... child items
    ],
],
```

---

## 6. Routes

```php
// routes/web.php
Route::middleware(['auth:sanctum', 'role:SUPER-ADMIN'])->prefix('system')->group(function () {
    Route::get('/overview', SystemManagementCenter::class)->name('system.overview');
    Route::get('/backup', BackupCenter::class)->name('system.backup');
    Route::get('/storage', StorageCenter::class)->name('system.storage');
    Route::get('/health', HealthMonitoring::class)->name('system.health');
    Route::get('/database', DatabaseMonitor::class)->name('system.database');
    Route::get('/queue', QueueMonitor::class)->name('system.queue');
    Route::get('/scheduler', SchedulerMonitor::class)->name('system.scheduler');
    Route::get('/security', SecurityCenter::class)->name('system.security');
    Route::get('/audit', AuditTrail::class)->name('system.audit');
    Route::get('/notification', NotificationCenter::class)->name('system.notification');
    Route::get('/maintenance', MaintenanceCenter::class)->name('system.maintenance');
    Route::get('/settings', SystemSettings::class)->name('system.settings');
    Route::get('/visitors', VisitorManagement::class)->name('system.visitors');
    Route::get('/devices', DeviceManagement::class)->name('system.devices');
    Route::get('/keys', AccessKeyManagement::class)->name('system.keys');
});
```

---

## 7. Testing

### 7.1 Unit Tests

```php
// tests/Unit/Services/SystemHealthServiceTest.php
- test_check_database_returns_ok_when_connected
- test_check_database_returns_error_when_disconnected
- test_check_redis_returns_ok_when_connected
- test_check_storage_returns_warning_when_above_80_percent
- test_check_queue_returns_pending_count
```

### 7.2 Feature Tests

```php
// tests/Feature/System/SystemManagementCenterTest.php
- test_super_admin_can_access_system_center
- test_admin_cannot_access_system_center
- test_user_cannot_access_system_center
- test_guest_redirected_to_login
- test_clear_cache_action_works
- test_health_cards_display_correct_status
```

---

## 8. Acceptance Criteria

| # | Kriteria | Status |
|---|---------|--------|
| 1 | SUPER-ADMIN dapat mengakses System Management Center | 🔲 |
| 2 | Non-SUPER-ADMIN mendapat 403 Forbidden | 🔲 |
| 3 | Health cards menampilkan status real-time untuk semua komponen | 🔲 |
| 4 | Quick actions berfungsi dengan konfirmasi SweetAlert | 🔲 |
| 5 | Alert panel menampilkan masalah aktif | 🔲 |
| 6 | Environment info akurat | 🔲 |
| 7 | Navigation cards mengarahkan ke modul yang benar | 🔲 |
| 8 | Auto-refresh setiap 30 detik via `wire:poll` | 🔲 |
| 9 | Responsive di mobile dan desktop | 🔲 |
| 10 | Menu muncul di sidebar untuk SUPER-ADMIN saja | 🔲 |
