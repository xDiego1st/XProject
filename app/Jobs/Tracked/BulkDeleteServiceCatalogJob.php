<?php

declare(strict_types=1);

namespace App\Jobs\Tracked;

use App\Models\ScheduledTaskLog;
use App\Models\ServiceCatalog;
use App\Models\User;
use App\Platform\Audit\SystemAuditLog;
use App\Platform\Audit\UnifiedAuditLogger;
use App\Platform\TaskQueue\AbortIfTaskCancelled;
use App\Platform\TaskQueue\TrackedJob;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class BulkDeleteServiceCatalogJob extends TrackedJob
{
    public int $tries = 1;

    public int $timeout = 1800;

    /**
     * @param  array<int, int|string>  $ids
     * @param  array{textSearch?: string, filter_status?: string, filter_type?: string, excluded_ids?: array<int, int|string>}  $filterCriteria
     * @param  array<string, mixed>  $meta
     */
    public function __construct(
        public array $ids = [],
        public bool $isAllMatching = false,
        public array $filterCriteria = [],
        public int $actorId = 0,
        string $token = '',
        array $meta = []
    ) {
        parent::__construct($token, $meta);
    }

    public function handle(): void
    {
        $startMicro = microtime(true);
        $startedAt = now();
        $chunkSize = 100;

        $normalizedIds = array_values(array_unique(array_filter(
            array_map(static fn ($id): int => is_numeric($id) ? (int) $id : 0, $this->ids),
            static fn (int $id): bool => $id > 0
        )));

        $excludedIds = array_values(array_unique(array_filter(
            array_map(static fn ($id): int => is_numeric($id) ? (int) $id : 0, (array) ($this->filterCriteria['excluded_ids'] ?? [])),
            static fn (int $id): bool => $id > 0
        )));

        $scope = $this->isAllMatching ? 'all_matching' : 'selected';
        $baseQuery = $this->buildQuery($excludedIds);
        $total = $this->isAllMatching ? (clone $baseQuery)->count() : count($normalizedIds);

        $this->progressInit($this->token, max(1, $total), [
            'title' => $this->meta['title'] ?? 'Scheduler Task V.1.0: Hapus Massal Layanan',
            'message' => $total > 0
                ? "Menghapus {$total} layanan pada katalog..."
                : 'Tidak ada layanan yang cocok untuk dihapus.',
        ]);

        if (Schema::hasTable('scheduled_task_logs')) {
            ScheduledTaskLog::create([
                'command_name' => "service_catalog:bulk-delete --scope={$scope} --total={$total}",
                'status' => 'pending',
                'duration_ms' => 0,
                'output_excerpt' => "Scheduler Task V.1.0: Memulai penghapusan massal katalog layanan ({$total} data, scope: {$scope}).",
                'started_at' => $startedAt,
            ]);
        }

        if ($total === 0) {
            $summary = 'Selesai: Tidak ada layanan yang perlu dihapus.';
            $this->progressDone($this->token, $summary);

            if (Schema::hasTable('scheduled_task_logs')) {
                ScheduledTaskLog::create([
                    'command_name' => "service_catalog:bulk-delete --scope={$scope} --total=0",
                    'status' => 'success',
                    'duration_ms' => (int) round((microtime(true) - $startMicro) * 1000),
                    'exit_code' => 0,
                    'output_excerpt' => $summary,
                    'started_at' => $startedAt,
                    'finished_at' => now(),
                ]);
            }

            return;
        }

        $processed = 0;
        $deletedCount = 0;
        $skippedCount = 0;

        try {
            if ($this->isAllMatching) {
                $maxId = (int) ((clone $baseQuery)->max('service_catalogs.id') ?? 0);
                $lastId = 0;

                while ($maxId > 0) {
                    AbortIfTaskCancelled::check($this->token);

                    $rows = (clone $baseQuery)
                        ->where('service_catalogs.id', '>', $lastId)
                        ->where('service_catalogs.id', '<=', $maxId)
                        ->orderBy('service_catalogs.id')
                        ->limit($chunkSize)
                        ->get();

                    if ($rows->isEmpty()) {
                        break;
                    }

                    $lastId = (int) $rows->last()->id;

                    foreach ($rows as $service) {
                        AbortIfTaskCancelled::check($this->token);

                        if (! $service->trashed()) {
                            $this->deleteServiceHierarchy($service);
                            $deletedCount++;
                        } else {
                            $skippedCount++;
                        }

                        $processed++;
                    }

                    $this->progressTick(
                        $this->token,
                        $rows->count(),
                        "Menghapus {$processed}/{$total} layanan..."
                    );
                }
            } else {
                foreach (array_chunk($normalizedIds, $chunkSize) as $chunkIds) {
                    AbortIfTaskCancelled::check($this->token);

                    $rows = ServiceCatalog::query()
                        ->whereIn('id', $chunkIds)
                        ->orderBy('id')
                        ->get()
                        ->keyBy('id');

                    foreach ($chunkIds as $id) {
                        AbortIfTaskCancelled::check($this->token);

                        $service = $rows->get($id);
                        if (! $service || $service->trashed()) {
                            $skippedCount++;
                        } else {
                            $this->deleteServiceHierarchy($service);
                            $deletedCount++;
                        }

                        $processed++;
                    }

                    $this->progressTick(
                        $this->token,
                        count($chunkIds),
                        "Menghapus {$processed}/{$total} layanan..."
                    );
                }
            }

            $durationSec = round(microtime(true) - $startMicro, 2);
            $durationMs = (int) round((microtime(true) - $startMicro) * 1000);
            $summary = "Hapus massal layanan selesai: {$deletedCount} berhasil dihapus, {$skippedCount} dilewati ({$durationSec}s).";

            $this->progressDone($this->token, $summary);

            if (Schema::hasTable('scheduled_task_logs')) {
                ScheduledTaskLog::create([
                    'command_name' => "service_catalog:bulk-delete --scope={$scope} --total={$total}",
                    'status' => 'success',
                    'duration_ms' => $durationMs,
                    'exit_code' => 0,
                    'output_excerpt' => $summary,
                    'started_at' => $startedAt,
                    'finished_at' => now(),
                ]);
            }

            $this->recordAudit($scope, $total, $deletedCount, $skippedCount, $durationSec, 'success');
        } catch (AbortIfTaskCancelled $e) {
            throw $e;
        } catch (Throwable $e) {
            $durationSec = round(microtime(true) - $startMicro, 2);
            $durationMs = (int) round((microtime(true) - $startMicro) * 1000);
            $this->progressFail($this->token, $e->getMessage());

            if (Schema::hasTable('scheduled_task_logs')) {
                ScheduledTaskLog::create([
                    'command_name' => "service_catalog:bulk-delete --scope={$scope} --total={$total}",
                    'status' => 'failed',
                    'duration_ms' => $durationMs,
                    'exit_code' => 1,
                    'output_excerpt' => 'Galat: '.$e->getMessage(),
                    'started_at' => $startedAt,
                    'finished_at' => now(),
                ]);
            }

            $this->recordAudit($scope, $total, $deletedCount, $skippedCount, $durationSec, 'failed', $e->getMessage());
        }
    }

    /**
     * @param  array<int, int>  $excludedIds
     */
    private function buildQuery(array $excludedIds): Builder
    {
        $query = ServiceCatalog::query()->whereNull('parent_id');

        if ($excludedIds !== []) {
            $query->whereNotIn('service_catalogs.id', $excludedIds);
        }

        $textSearch = trim((string) ($this->filterCriteria['textSearch'] ?? ''));
        if ($textSearch !== '') {
            $likeOp = DB::connection()->getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';
            $term = '%'.$textSearch.'%';

            $query->where(static function (Builder $q) use ($likeOp, $term): void {
                $q->where('name', $likeOp, $term)
                    ->orWhere('type', $likeOp, $term)
                    ->orWhereHas('children', static function (Builder $childQuery) use ($likeOp, $term): void {
                        $childQuery->where('name', $likeOp, $term)
                            ->orWhere('type', $likeOp, $term);
                    });
            });
        }

        $filterStatus = (string) ($this->filterCriteria['filter_status'] ?? '');
        if ($filterStatus !== '') {
            $query->where('is_active', $filterStatus === '1');
        }

        $filterType = (string) ($this->filterCriteria['filter_type'] ?? '');
        if ($filterType !== '') {
            $query->where(static function (Builder $q) use ($filterType): void {
                $q->where('type', $filterType)
                    ->orWhereHas('children', static fn (Builder $cq) => $cq->where('type', $filterType));
            });
        }

        return $query;
    }

    private function deleteServiceHierarchy(ServiceCatalog $service): void
    {
        $children = $service->children()->get();
        foreach ($children as $child) {
            $this->deleteServiceHierarchy($child);
        }

        if (! $service->trashed()) {
            $service->delete();
        }
    }

    private function recordAudit(
        string $scope,
        int $total,
        int $deletedCount,
        int $skippedCount,
        float $duration,
        string $status,
        ?string $error = null
    ): void {
        try {
            if (! Schema::hasTable('system_audit_logs')) {
                return;
            }

            $actor = $this->actorId > 0 ? User::find($this->actorId) : null;
            UnifiedAuditLogger::record(
                stream: SystemAuditLog::STREAM_SYSTEM,
                action: 'SERVICE_CATALOG_BULK_DELETE',
                subject: ['type' => ServiceCatalog::class, 'id' => $scope, 'label' => 'Hapus Massal Katalog Layanan'],
                metadata: [
                    'scope' => $scope,
                    'total' => $total,
                    'deleted' => $deletedCount,
                    'skipped' => $skippedCount,
                    'duration_sec' => $duration,
                    'filters' => $this->filterCriteria,
                    'error' => $error,
                ],
                module: 'service_catalog',
                status: $status,
                severity: $status === 'failed' ? 'error' : 'warning',
                actor: $actor
            );
        } catch (Throwable) {
            // Non-blocking audit log
        }
    }
}
