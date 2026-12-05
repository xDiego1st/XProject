<?php

declare(strict_types=1);

namespace App\Jobs\Tracked;

use App\Models\ScheduledTaskLog;
use App\Platform\TaskQueue\AbortIfTaskCancelled;
use App\Platform\TaskQueue\TrackedJob;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class BulkDeleteNotificationDeliveriesJob extends TrackedJob
{
    public int $tries = 1;

    public int $timeout = 1800;

    /**
     * @param  array<int, int|string>  $ids
     * @param  array{textSearch?: string, filter_channel?: string, filter_status?: string, excluded_ids?: array<int, int|string>}  $filterCriteria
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
        $this->onQueue((string) config('platform.notifications.queue', 'notifications'));
    }

    public function handle(): void
    {
        $startMicro = microtime(true);
        $startedAt = now();
        $chunkSize = 200;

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
        $total = $this->isAllMatching
            ? (clone $baseQuery)->count('notification_deliveries.id')
            : count($normalizedIds);

        $this->progressInit($this->token, max(1, $total), [
            'title' => $this->meta['title'] ?? 'Hapus Massal Log Pengiriman',
            'message' => $total > 0
                ? "Menghapus {$total} log pengiriman notifikasi..."
                : 'Tidak ada log pengiriman yang cocok untuk dihapus.',
        ]);

        if (Schema::hasTable('scheduled_task_logs')) {
            ScheduledTaskLog::create([
                'command_name' => "notifications:bulk-delete-deliveries --scope={$scope} --total={$total}",
                'status' => 'pending',
                'duration_ms' => 0,
                'output_excerpt' => "Scheduler Task V.1.0: Memulai penghapusan massal log pengiriman ({$total} data, scope: {$scope}).",
                'started_at' => $startedAt,
            ]);
        }

        if ($total === 0) {
            $summary = 'Selesai: Tidak ada log pengiriman yang perlu dihapus.';
            $this->progressDone($this->token, $summary);

            if (Schema::hasTable('scheduled_task_logs')) {
                ScheduledTaskLog::create([
                    'command_name' => "notifications:bulk-delete-deliveries --scope={$scope} --total=0",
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

        try {
            if ($this->isAllMatching) {
                $maxId = (int) ((clone $baseQuery)->max('notification_deliveries.id') ?? 0);
                $lastId = 0;

                while ($maxId > 0) {
                    AbortIfTaskCancelled::check($this->token);

                    $chunkIds = (clone $baseQuery)
                        ->where('notification_deliveries.id', '>', $lastId)
                        ->where('notification_deliveries.id', '<=', $maxId)
                        ->orderBy('notification_deliveries.id')
                        ->limit($chunkSize)
                        ->pluck('notification_deliveries.id')
                        ->map(static fn ($id): int => (int) $id)
                        ->values()
                        ->all();

                    if ($chunkIds === []) {
                        break;
                    }

                    $lastId = max($chunkIds);

                    $deleted = DB::table('notification_deliveries')
                        ->whereIn('id', $chunkIds)
                        ->delete();

                    $deletedCount += (int) $deleted;
                    $processed += count($chunkIds);

                    $this->progressTick(
                        $this->token,
                        count($chunkIds),
                        "Menghapus {$processed}/{$total} log pengiriman..."
                    );
                }
            } else {
                foreach (array_chunk($normalizedIds, $chunkSize) as $chunkIds) {
                    AbortIfTaskCancelled::check($this->token);

                    $deleted = DB::table('notification_deliveries')
                        ->whereIn('id', $chunkIds)
                        ->delete();

                    $deletedCount += (int) $deleted;
                    $processed += count($chunkIds);

                    $this->progressTick(
                        $this->token,
                        count($chunkIds),
                        "Menghapus {$processed}/{$total} log pengiriman..."
                    );
                }
            }

            $durationSec = round(microtime(true) - $startMicro, 2);
            $durationMs = (int) round((microtime(true) - $startMicro) * 1000);
            $summary = "Hapus massal log pengiriman selesai: {$deletedCount} log dihapus ({$durationSec}s).";

            $this->progressDone($this->token, $summary);

            if (Schema::hasTable('scheduled_task_logs')) {
                ScheduledTaskLog::create([
                    'command_name' => "notifications:bulk-delete-deliveries --scope={$scope} --total={$total}",
                    'status' => 'success',
                    'duration_ms' => $durationMs,
                    'exit_code' => 0,
                    'output_excerpt' => $summary,
                    'started_at' => $startedAt,
                    'finished_at' => now(),
                ]);
            }
        } catch (AbortIfTaskCancelled $e) {
            throw $e;
        } catch (Throwable $e) {
            $durationMs = (int) round((microtime(true) - $startMicro) * 1000);
            $this->progressFail($this->token, $e->getMessage());

            if (Schema::hasTable('scheduled_task_logs')) {
                ScheduledTaskLog::create([
                    'command_name' => "notifications:bulk-delete-deliveries --scope={$scope} --total={$total}",
                    'status' => 'failed',
                    'duration_ms' => $durationMs,
                    'exit_code' => 1,
                    'output_excerpt' => 'Galat: '.$e->getMessage(),
                    'started_at' => $startedAt,
                    'finished_at' => now(),
                ]);
            }
        }
    }

    /**
     * @param  array<int, int>  $excludedIds
     */
    private function buildQuery(array $excludedIds): Builder
    {
        $query = DB::table('notification_deliveries')
            ->leftJoin('users', 'notification_deliveries.user_id', '=', 'users.id');

        if ($excludedIds !== []) {
            $query->whereNotIn('notification_deliveries.id', $excludedIds);
        }

        $textSearch = trim((string) ($this->filterCriteria['textSearch'] ?? ''));
        if ($textSearch !== '') {
            $likeOp = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $term = '%'.$textSearch.'%';
            $query->where(static function (Builder $q) use ($likeOp, $term): void {
                $q
                    ->where('users.name', $likeOp, $term)
                    ->orWhere('users.email', $likeOp, $term)
                    ->orWhere('notification_deliveries.recipient_masked', $likeOp, $term)
                    ->orWhere('notification_deliveries.template_key', $likeOp, $term);
            });
        }

        $filterChannel = (string) ($this->filterCriteria['filter_channel'] ?? '');
        if ($filterChannel !== '') {
            if ($filterChannel === 'whatsapp') {
                $query->whereIn('notification_deliveries.channel', ['whatsapp', 'wa']);
            } else {
                $query->where('notification_deliveries.channel', $filterChannel);
            }
        }

        $filterStatus = (string) ($this->filterCriteria['filter_status'] ?? '');
        if ($filterStatus !== '') {
            $query->where('notification_deliveries.status', $filterStatus);
        }

        return $query;
    }
}
