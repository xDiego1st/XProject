<?php

declare(strict_types=1);

namespace App\Jobs\Tracked;

use App\Models\ScheduledTaskLog;
use App\Models\User;
use App\Platform\Audit\SystemAuditLog;
use App\Platform\Audit\UnifiedAuditLogger;
use App\Platform\System\Backup\Backup;
use App\Platform\System\Backup\BackupService;
use App\Platform\TaskQueue\AbortIfTaskCancelled;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Schema;
use Throwable;

class BulkBackupDeleteJob extends TrackedJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 1;

    public int $timeout = 1800;

    /**
     * @param  array<int, int|string>  $ids
     * @param  array{textSearch?: string, filter_type?: string, filter_status?: string, excluded_ids?: array<int, int|string>}  $filterCriteria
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

    public function handle(BackupService $service): void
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
            'title' => $this->meta['title'] ?? 'Scheduler Task V.1.0: Hapus Massal Backup',
            'message' => $total > 0
                ? "Memulai penghapusan {$total} arsip backup..."
                : 'Tidak ada arsip backup yang cocok untuk dihapus.',
        ]);

        if (Schema::hasTable('scheduled_task_logs')) {
            ScheduledTaskLog::create([
                'command_name' => "backup:bulk-delete --scope={$scope} --total={$total}",
                'status' => 'pending',
                'duration_ms' => 0,
                'output_excerpt' => "Scheduler Task V.1.0: Memulai penghapusan massal backup ({$total} data, scope: {$scope}).",
                'started_at' => $startedAt,
            ]);
        }

        if ($total === 0) {
            $summary = 'Selesai: Tidak ada arsip backup yang perlu dihapus.';
            $this->progressDone($this->token, $summary);

            if (Schema::hasTable('scheduled_task_logs')) {
                ScheduledTaskLog::create([
                    'command_name' => "backup:bulk-delete --scope={$scope} --total=0",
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
        $succeeded = 0;
        $skipped = 0;
        $failed = 0;

        try {
            if ($this->isAllMatching) {
                $maxId = (int) ((clone $baseQuery)->max('backups.id') ?? 0);
                $lastId = 0;

                while ($maxId > 0) {
                    AbortIfTaskCancelled::check($this->token);

                    $rows = (clone $baseQuery)
                        ->where('backups.id', '>', $lastId)
                        ->where('backups.id', '<=', $maxId)
                        ->orderBy('backups.id')
                        ->limit($chunkSize)
                        ->get();

                    if ($rows->isEmpty()) {
                        break;
                    }

                    $lastId = (int) $rows->last()->id;

                    foreach ($rows as $backup) {
                        AbortIfTaskCancelled::check($this->token);

                        try {
                            $service->delete($backup);
                            $succeeded++;
                        } catch (Throwable) {
                            $failed++;
                        }

                        $processed++;
                    }

                    $this->progressTick(
                        $this->token,
                        $rows->count(),
                        "Menghapus {$processed}/{$total} arsip backup..."
                    );
                }
            } else {
                foreach (array_chunk($normalizedIds, $chunkSize) as $chunkIds) {
                    AbortIfTaskCancelled::check($this->token);

                    $rows = Backup::query()
                        ->whereIn('id', $chunkIds)
                        ->orderBy('id')
                        ->get()
                        ->keyBy('id');

                    foreach ($chunkIds as $id) {
                        AbortIfTaskCancelled::check($this->token);

                        $backup = $rows->get($id);
                        if (! $backup) {
                            $skipped++;
                        } else {
                            try {
                                $service->delete($backup);
                                $succeeded++;
                            } catch (Throwable) {
                                $failed++;
                            }
                        }

                        $processed++;
                    }

                    $this->progressTick(
                        $this->token,
                        count($chunkIds),
                        "Menghapus {$processed}/{$total} arsip backup..."
                    );
                }
            }

            $durationSec = round(microtime(true) - $startMicro, 2);
            $durationMs = (int) round((microtime(true) - $startMicro) * 1000);
            $status = ($failed > 0 && $succeeded === 0) ? 'failed' : 'success';
            $summary = "Hapus massal backup selesai: {$succeeded} berhasil, {$skipped} dilewati, {$failed} gagal ({$durationSec}s).";

            $this->progressDone($this->token, $summary);

            if (Schema::hasTable('scheduled_task_logs')) {
                ScheduledTaskLog::create([
                    'command_name' => "backup:bulk-delete --scope={$scope} --total={$total}",
                    'status' => $status,
                    'duration_ms' => $durationMs,
                    'exit_code' => $status === 'success' ? 0 : 1,
                    'output_excerpt' => $summary,
                    'started_at' => $startedAt,
                    'finished_at' => now(),
                ]);
            }

            $this->recordAudit($scope, $total, $succeeded, $skipped, $failed, $durationSec, $status);
        } catch (AbortIfTaskCancelled $e) {
            throw $e;
        } catch (Throwable $e) {
            $durationSec = round(microtime(true) - $startMicro, 2);
            $durationMs = (int) round((microtime(true) - $startMicro) * 1000);
            $this->progressFail($this->token, $e->getMessage());

            if (Schema::hasTable('scheduled_task_logs')) {
                ScheduledTaskLog::create([
                    'command_name' => "backup:bulk-delete --scope={$scope} --total={$total}",
                    'status' => 'failed',
                    'duration_ms' => $durationMs,
                    'exit_code' => 1,
                    'output_excerpt' => 'Galat: '.$e->getMessage(),
                    'started_at' => $startedAt,
                    'finished_at' => now(),
                ]);
            }

            $this->recordAudit($scope, $total, $succeeded, $skipped, $failed, $durationSec, 'failed', $e->getMessage());
        }
    }

    /**
     * @param  array<int, int>  $excludedIds
     */
    private function buildQuery(array $excludedIds): Builder
    {
        $query = Backup::query();

        if ($excludedIds !== []) {
            $query->whereNotIn('backups.id', $excludedIds);
        }

        $textSearch = trim((string) ($this->filterCriteria['textSearch'] ?? ''));
        if ($textSearch !== '') {
            $likeOp = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $term = '%'.$textSearch.'%';
            $query->where(function (Builder $q) use ($likeOp, $term): void {
                $q->where('filename', $likeOp, $term)
                    ->orWhere('backup_type', $likeOp, $term)
                    ->orWhere('strategy', $likeOp, $term)
                    ->orWhere('sha256_checksum', $likeOp, $term);
            });
        }

        $filterType = (string) ($this->filterCriteria['filter_type'] ?? '');
        if ($filterType !== '') {
            $query->where('backup_type', $filterType);
        }

        $filterStatus = (string) ($this->filterCriteria['filter_status'] ?? '');
        if ($filterStatus !== '') {
            $query->where('status', $filterStatus);
        }

        return $query;
    }

    private function recordAudit(
        string $scope,
        int $total,
        int $succeeded,
        int $skipped,
        int $failed,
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
                action: 'BACKUP_BULK_DELETE',
                subject: ['type' => 'Backup', 'id' => $scope, 'label' => 'Hapus Massal Backup'],
                metadata: [
                    'scope' => $scope,
                    'total' => $total,
                    'succeeded' => $succeeded,
                    'skipped' => $skipped,
                    'failed' => $failed,
                    'duration_sec' => $duration,
                    'filters' => $this->filterCriteria,
                    'error' => $error,
                ],
                module: 'backup_center',
                status: $status,
                severity: $status === 'failed' ? 'error' : 'warning',
                actor: $actor
            );
        } catch (Throwable) {
            // Non-blocking audit log
        }
    }
}
