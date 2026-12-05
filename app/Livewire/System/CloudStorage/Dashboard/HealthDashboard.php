<?php

declare(strict_types=1);

namespace App\Livewire\System\CloudStorage\Dashboard;

use App\Models\CloudStorageConnection;
use App\Models\CloudStorageUpload;
use App\Platform\Storage\CloudStorageManager;
use App\Policies\StoragePolicy;
use App\Traits\WithProgressiveDeferredLoad;
use App\Traits\WithSweetAlert;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;
use Throwable;

class HealthDashboard extends Component
{
    use WithProgressiveDeferredLoad;
    use WithSweetAlert;

    public ?int $defaultConnectionId = null;

    public ?int $selectedConnectionId = null;

    public string $uploadStatusFilter = 'all';

    public int $healthScore = 0;

    public int $storageUsed = 0;

    public int $storageTotal = 0;

    public float $apiLatency = 0;

    public string $apiStatus = 'Unknown';

    public string $lastCheckedAt = '-';

    /** @var Collection<int, CloudStorageUpload> */
    public Collection $recentUploads;

    /** @var array<int, array<string, mixed>> */
    public array $providers = [];

    /** @var array<string, int|float|string> */
    public array $stats = [
        'uploaded_today_gb' => 0,
        'uploaded_today_label' => '0 B',
        'total_uploaded_label' => '0 B',
        'total_uploads' => 0,
        'completed_uploads' => 0,
        'failed_jobs' => 0,
        'active_providers' => 0,
        'pending_queue' => 0,
        'success_rate' => 100,
    ];

    public function mount(): void
    {
        Gate::authorize('viewAny', StoragePolicy::class);
        $this->recentUploads = collect();
        $this->mountWithProgressiveDeferredLoad();
    }

    public function selectConnection(int $connectionId): void
    {
        Gate::authorize('viewAny', StoragePolicy::class);
        $this->selectedConnectionId = $connectionId;
    }

    public function setUploadStatusFilter(string $status): void
    {
        Gate::authorize('viewAny', StoragePolicy::class);
        $this->uploadStatusFilter = in_array($status, ['all', 'completed', 'pending', 'failed'], true) ? $status : 'all';
    }

    public function refreshHealth(): void
    {
        Gate::authorize('viewAny', StoragePolicy::class);

        if (Schema::hasTable('cloud_storage_connections')) {
            $ids = CloudStorageConnection::where('is_active', true)->pluck('id');
            foreach ($ids as $id) {
                Cache::forget('cloud_storage_health_'.$id);
            }
        }

        $this->lastCheckedAt = now()->format('H:i:s');
        $this->alertMessageSuccess('Berhasil', 'Status kesehatan & metrik cloud storage berhasil diperbarui.');
    }

    public function loadMetrics(CloudStorageConnection $connection): void
    {
        $metrics = Cache::remember('cloud_storage_health_'.$connection->id, 60, static function () use ($connection): ?array {
            try {
                $health = app(CloudStorageManager::class)->checkHealth($connection);
                $meta = $health['metadata'] ?? [];

                return [
                    'latency' => (float) ($health['latency_ms'] ?? 0),
                    'isHealthy' => (bool) ($health['healthy'] ?? false),
                    'status' => ($health['healthy'] ?? false) ? 'Online' : 'Offline',
                    'used' => (int) ($meta['quota_used'] ?? 0),
                    'total' => (int) ($meta['quota_limit'] ?? 0),
                    'checked_at' => now()->format('H:i:s'),
                ];
            } catch (Throwable) {
                return null;
            }
        });

        if ($metrics) {
            $this->apiLatency = (float) $metrics['latency'];
            $this->apiStatus = (string) $metrics['status'];
            $this->storageUsed = (int) $metrics['used'];
            $this->storageTotal = (int) $metrics['total'];
            $this->healthScore = $metrics['isHealthy'] ? 100 : 0;
            $this->lastCheckedAt = (string) ($metrics['checked_at'] ?? now()->format('H:i:s'));
        }
    }

    public function loadSystemStats(): void
    {
        if (! Schema::hasTable('cloud_storage_connections')) {
            return;
        }

        $todayStart = now()->startOfDay()->format('Y-m-d H:i:s');
        $todayEnd = now()->endOfDay()->format('Y-m-d H:i:s');

        $uploadedTodayBytes = 0;
        $totalUploadedBytes = 0;
        $totalUploads = 0;
        $completedUploads = 0;
        $failedJobs = 0;
        $pendingQueue = 0;

        if (Schema::hasTable('cloud_storage_uploads')) {
            $agg = CloudStorageUpload::query()
                ->select([
                    DB::raw('COUNT(*) as total_uploads'),
                    DB::raw("SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_uploads"),
                    DB::raw("SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed_jobs"),
                    DB::raw("SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_queue"),
                    DB::raw("SUM(CASE WHEN status = 'completed' THEN COALESCE(size_bytes, 0) ELSE 0 END) as total_bytes"),
                ])
                ->first();

            $totalUploads = (int) ($agg->total_uploads ?? 0);
            $completedUploads = (int) ($agg->completed_uploads ?? 0);
            $failedJobs = (int) ($agg->failed_jobs ?? 0);
            $pendingQueue = (int) ($agg->pending_queue ?? 0);
            $totalUploadedBytes = (int) ($agg->total_bytes ?? 0);

            $uploadedTodayBytes = (int) CloudStorageUpload::where('status', 'completed')
                ->whereBetween('completed_at', [$todayStart, $todayEnd])
                ->sum('size_bytes');

            $recentQuery = CloudStorageUpload::with('connection')->latest('id')->limit(8);
            if ($this->uploadStatusFilter !== 'all') {
                $recentQuery->where('status', $this->uploadStatusFilter);
            }
            $this->recentUploads = $recentQuery->get();
        } else {
            $this->recentUploads = collect();
        }

        $settled = $completedUploads + $failedJobs;
        $successRate = $settled > 0 ? round(($completedUploads / $settled) * 100, 1) : 100.0;

        $this->stats = [
            'uploaded_today_gb' => round($uploadedTodayBytes / (1024 * 1024 * 1024), 4),
            'uploaded_today_label' => $this->formatBytes($uploadedTodayBytes),
            'total_uploaded_label' => $this->formatBytes($totalUploadedBytes),
            'total_uploads' => $totalUploads,
            'completed_uploads' => $completedUploads,
            'failed_jobs' => $failedJobs,
            'active_providers' => CloudStorageConnection::where('is_active', true)->count(),
            'pending_queue' => $pendingQueue,
            'success_rate' => $successRate,
        ];
    }

    protected function formatBytes(int $bytes): string
    {
        if ($bytes <= 0) {
            return '0 B';
        }

        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $power = (int) min(count($units) - 1, floor(log($bytes, 1024)));
        $value = $bytes / (1024 ** $power);

        return number_format($value, $power === 0 ? 0 : 2).' '.$units[$power];
    }

    public function render()
    {
        Gate::authorize('viewAny', StoragePolicy::class);

        $this->providers = [];

        if ($this->readyToLoad && Schema::hasTable('cloud_storage_connections')) {
            $activeConnections = CloudStorageConnection::where('is_active', true)
                ->orderByDesc('is_default')
                ->orderBy('name')
                ->get();

            $defaultConnection = $activeConnections->first();
            $this->defaultConnectionId = $defaultConnection?->id;

            $selected = $this->selectedConnectionId !== null
                ? ($activeConnections->firstWhere('id', $this->selectedConnectionId) ?? $defaultConnection)
                : $defaultConnection;

            $this->selectedConnectionId = $selected?->id;

            foreach ($activeConnections as $conn) {
                $cached = Cache::get('cloud_storage_health_'.$conn->id);
                $this->providers[] = [
                    'id' => $conn->id,
                    'name' => $conn->name,
                    'driver' => strtoupper((string) $conn->driver),
                    'is_default' => (bool) $conn->is_default,
                    'status' => is_array($cached) ? (string) ($cached['status'] ?? 'Ready') : 'Ready',
                    'latency' => is_array($cached) ? (float) ($cached['latency'] ?? 0) : null,
                    'is_healthy' => is_array($cached) ? (bool) ($cached['isHealthy'] ?? true) : true,
                ];
            }

            if ($selected) {
                $this->loadMetrics($selected);
            }

            $this->loadSystemStats();
        }

        return view('livewire.system.cloud-storage.dashboard.health-dashboard')
            ->layout('layouts.base')
            ->layoutData(['title' => 'Cloud Storage Health Dashboard']);
    }
}
