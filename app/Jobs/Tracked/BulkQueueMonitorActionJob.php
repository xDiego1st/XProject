<?php

declare(strict_types=1);

namespace App\Jobs\Tracked;

use App\Models\ScheduledTaskLog;
use App\Models\User;
use App\Platform\Audit\SystemAuditLog;
use App\Platform\Audit\UnifiedAuditLogger;
use App\Platform\TaskQueue\AbortIfTaskCancelled;
use App\Services\System\QueueMonitorService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Schema;
use Throwable;

class BulkQueueMonitorActionJob extends TrackedJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 1;

    public int $timeout = 1800;

    /**
     * @var array<int, string>
     */
    protected const ALLOWED_ACTIONS = [
        'delete',
        'retry',
        'flush_all',
        'retry_all',
    ];

    /**
     * @param  array<int, int|string>  $ids
     * @param  array{textSearch?: string, filter_queue?: string, filter_connection?: string, filter_period?: string, excluded_ids?: array<int, int|string>}  $filterCriteria
     * @param  array<string, mixed>  $meta
     */
    public function __construct(
        public string $action,
        public array $ids = [],
        public bool $isAllMatching = false,
        public array $filterCriteria = [],
        public int $actorId = 0,
        string $token = '',
        array $meta = []
    ) {
        parent::__construct($token, $meta);
    }

    public function handle(QueueMonitorService $service): void
    {
        $startMicro = microtime(true);

        if (! in_array($this->action, self::ALLOWED_ACTIONS, true)) {
            $this->progressFail($this->token, "Aksi Queue Monitor '{$this->action}' tidak dikenali.");

            return;
        }

        $normalizedIds = array_values(array_unique(array_filter(
            array_map(static fn ($id): int => is_numeric($id) ? (int) $id : 0, $this->ids),
            static fn (int $id): bool => $id > 0
        )));

        $isGlobalAction = in_array($this->action, ['flush_all', 'retry_all'], true);
        $isAll = $this->isAllMatching || $isGlobalAction;
        $effectiveFilters = $isGlobalAction ? [] : $this->filterCriteria;
        $scope = $isGlobalAction ? 'global' : ($isAll ? 'all_matching' : 'selected');

        $baseQuery = $service->buildFilteredFailedJobsQuery($effectiveFilters);
        $total = $isAll ? (clone $baseQuery)->count() : count($normalizedIds);

        $actionLabel = match ($this->action) {
            'delete' => 'Hapus Permanen Failed Jobs Terpilih',
            'retry' => 'Coba Ulang (Retry) Failed Jobs Terpilih',
            'flush_all' => 'Bersihkan Semua Failed Jobs',
            'retry_all' => 'Retry Semua Failed Jobs',
        };

        $this->progressInit($this->token, max(1, $total), [
            'title' => $this->meta['title'] ?? "Scheduler Task V.1.0: {$actionLabel}",
            'message' => $total > 0
                ? "Memulai eksekusi '{$actionLabel}' untuk {$total} failed jobs..."
                : 'Tidak ada failed jobs yang cocok untuk diproses.',
        ]);

        if (Schema::hasTable('scheduled_task_logs')) {
            ScheduledTaskLog::create([
                'command' => "queue:bulk-monitor --action={$this->action} --scope={$scope} --total={$total}",
                'status' => 'pending',
                'duration' => 0,
                'output' => "Scheduler Task V.1.0: Memulai {$actionLabel} ({$total} data, scope: {$scope}).",
            ]);
        }

        if ($total === 0) {
            $summary = 'Selesai: Tidak ada failed jobs yang perlu diproses.';
            $this->progressDone($this->token, $summary);

            $duration = round(microtime(true) - $startMicro, 2);
            if (Schema::hasTable('scheduled_task_logs')) {
                ScheduledTaskLog::create([
                    'command' => "queue:bulk-monitor --action={$this->action} --scope={$scope} --total=0",
                    'status' => 'success',
                    'duration' => $duration,
                    'output' => $summary,
                ]);
            }

            return;
        }

        $processed = 0;
        $succeeded = 0;
        $skipped = 0;
        $failed = 0;

        try {
            if (in_array($this->action, ['delete', 'flush_all'], true)) {
                $chunkSize = 500;

                if ($isAll) {
                    $maxId = (int) ((clone $baseQuery)->max('id') ?? 0);
                    $lastId = 0;

                    while ($maxId > 0) {
                        AbortIfTaskCancelled::check($this->token);

                        $chunkIds = (clone $baseQuery)
                            ->where('id', '>', $lastId)
                            ->where('id', '<=', $maxId)
                            ->orderBy('id')
                            ->limit($chunkSize)
                            ->pluck('id')
                            ->map(static fn ($id): int => (int) $id)
                            ->all();

                        if ($chunkIds === []) {
                            break;
                        }

                        $lastId = (int) end($chunkIds);
                        $deletedCount = $service->deleteJobsByIds($chunkIds);
                        $succeeded += $deletedCount;
                        $skipped += max(0, count($chunkIds) - $deletedCount);
                        $processed += count($chunkIds);

                        $this->progressTick(
                            $this->token,
                            count($chunkIds),
                            "Menghapus {$processed}/{$total} failed jobs..."
                        );
                    }
                } else {
                    foreach (array_chunk($normalizedIds, $chunkSize) as $chunkIds) {
                        AbortIfTaskCancelled::check($this->token);

                        $deletedCount = $service->deleteJobsByIds($chunkIds);
                        $succeeded += $deletedCount;
                        $skipped += max(0, count($chunkIds) - $deletedCount);
                        $processed += count($chunkIds);

                        $this->progressTick(
                            $this->token,
                            count($chunkIds),
                            "Menghapus {$processed}/{$total} failed jobs..."
                        );
                    }
                }
            } else {
                $chunkSize = 100;

                if ($isAll) {
                    $maxId = (int) ((clone $baseQuery)->max('id') ?? 0);
                    $lastId = 0;

                    while ($maxId > 0) {
                        AbortIfTaskCancelled::check($this->token);

                        $rows = (clone $baseQuery)
                            ->where('id', '>', $lastId)
                            ->where('id', '<=', $maxId)
                            ->orderBy('id')
                            ->limit($chunkSize)
                            ->get(['id', 'uuid', 'connection', 'queue']);

                        if ($rows->isEmpty()) {
                            break;
                        }

                        $lastId = (int) $rows->last()->id;
                        $tickCounter = 0;

                        foreach ($rows as $row) {
                            AbortIfTaskCancelled::check($this->token);

                            if ($service->retryJobRecord($row)) {
                                $succeeded++;
                            } else {
                                $failed++;
                            }

                            $processed++;
                            $tickCounter++;

                            if ($tickCounter >= 20) {
                                $this->progressTick(
                                    $this->token,
                                    $tickCounter,
                                    "Me-retry {$processed}/{$total} failed jobs..."
                                );
                                $tickCounter = 0;
                            }
                        }

                        if ($tickCounter > 0) {
                            $this->progressTick(
                                $this->token,
                                $tickCounter,
                                "Me-retry {$processed}/{$total} failed jobs..."
                            );
                        }
                    }
                } else {
                    foreach (array_chunk($normalizedIds, $chunkSize) as $chunkIds) {
                        AbortIfTaskCancelled::check($this->token);

                        $rows = $service->failedJobsTableQuery()
                            ->whereIn('id', $chunkIds)
                            ->orderBy('id')
                            ->get(['id', 'uuid', 'connection', 'queue'])
                            ->keyBy('id');

                        $tickCounter = 0;

                        foreach ($chunkIds as $id) {
                            AbortIfTaskCancelled::check($this->token);

                            $row = $rows->get($id);
                            if (! $row) {
                                $skipped++;
                            } elseif ($service->retryJobRecord($row)) {
                                $succeeded++;
                            } else {
                                $failed++;
                            }

                            $processed++;
                            $tickCounter++;

                            if ($tickCounter >= 20) {
                                $this->progressTick(
                                    $this->token,
                                    $tickCounter,
                                    "Me-retry {$processed}/{$total} failed jobs..."
                                );
                                $tickCounter = 0;
                            }
                        }

                        if ($tickCounter > 0) {
                            $this->progressTick(
                                $this->token,
                                $tickCounter,
                                "Me-retry {$processed}/{$total} failed jobs..."
                            );
                        }
                    }
                }
            }

            $duration = round(microtime(true) - $startMicro, 2);
            $status = ($failed > 0 && $succeeded === 0) ? 'failed' : 'success';
            $summary = "{$actionLabel} selesai: {$succeeded} berhasil, {$skipped} dilewati, {$failed} gagal ({$duration}s).";

            $this->progressDone($this->token, $summary);

            if (Schema::hasTable('scheduled_task_logs')) {
                ScheduledTaskLog::create([
                    'command' => "queue:bulk-monitor --action={$this->action} --scope={$scope} --total={$total}",
                    'status' => $status,
                    'duration' => $duration,
                    'output' => $summary,
                ]);
            }

            $this->recordAudit($actionLabel, $scope, $total, $succeeded, $skipped, $failed, $duration, $effectiveFilters, $status);
        } catch (AbortIfTaskCancelled $e) {
            throw $e;
        } catch (Throwable $e) {
            $duration = round(microtime(true) - $startMicro, 2);
            $this->progressFail($this->token, $e->getMessage());

            if (Schema::hasTable('scheduled_task_logs')) {
                ScheduledTaskLog::create([
                    'command' => "queue:bulk-monitor --action={$this->action} --scope={$scope} --total={$total}",
                    'status' => 'failed',
                    'duration' => $duration,
                    'output' => 'Galat: '.$e->getMessage(),
                ]);
            }

            $this->recordAudit($actionLabel, $scope, $total, $succeeded, $skipped, $failed, $duration, $effectiveFilters, 'failed', $e->getMessage());
        }
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    protected function recordAudit(
        string $actionLabel,
        string $scope,
        int $total,
        int $succeeded,
        int $skipped,
        int $failed,
        float $duration,
        array $filters,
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
                action: 'QUEUE_MONITOR_BULK_'.strtoupper($this->action),
                subject: ['type' => 'QueueMonitor', 'id' => $this->action, 'label' => $actionLabel],
                metadata: [
                    'action' => $this->action,
                    'scope' => $scope,
                    'total' => $total,
                    'succeeded' => $succeeded,
                    'skipped' => $skipped,
                    'failed' => $failed,
                    'duration_sec' => $duration,
                    'filters' => $filters,
                    'error' => $error,
                ],
                module: 'queue_monitor',
                status: $status,
                severity: $status === 'failed' ? 'error' : 'info',
                actor: $actor
            );
        } catch (Throwable) {
            // Non-blocking audit log
        }
    }
}
