<?php

declare(strict_types=1);

namespace App\Services\System;

use App\Platform\TaskQueue\QueueRegistryService;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Throwable;

class QueueMonitorService
{
    public function __construct(
        protected ?QueueRegistryService $queueRegistry = null
    ) {
        $this->queueRegistry ??= app(QueueRegistryService::class);
    }

    public function failedJobsConnection(): ?string
    {
        $conn = config('queue.failed.database');

        return is_string($conn) && $conn !== '' ? $conn : null;
    }

    public function failedJobsTable(): string
    {
        $table = config('queue.failed.table', 'failed_jobs');

        return is_string($table) && $table !== '' ? $table : 'failed_jobs';
    }

    public function isUuidDriver(): bool
    {
        return config('queue.failed.driver') === 'database-uuids';
    }

    public function failedJobsTableQuery(): Builder
    {
        return DB::connection($this->failedJobsConnection())->table($this->failedJobsTable());
    }

    /**
     * Collect all monitored queues via non-blocking QueueRegistryService::discoverQueues().
     *
     * @return array<int, string>
     */
    public function getConfiguredQueues(): array
    {
        return $this->queueRegistry->discoverQueues(includeFailed: true);
    }

    /**
     * @return array<int, string>
     */
    public function getDistinctConnections(): array
    {
        $defaults = ['redis', 'database'];

        $fromFailedJobs = [];
        try {
            $fromFailedJobs = $this->failedJobsTableQuery()
                ->select('connection')
                ->whereNotNull('connection')
                ->distinct()
                ->pluck('connection')
                ->map(static fn ($c): string => trim((string) $c))
                ->filter()
                ->all();
        } catch (Throwable) {
            $fromFailedJobs = [];
        }

        return array_values(array_unique(array_filter(array_merge($defaults, $fromFailedJobs))));
    }

    /**
     * Get queue sizes and failure summary metrics across configured queues.
     * Gracefully degrades to 0 pending when Redis/queue broker is offline.
     *
     * @return array{
     *     driver: string,
     *     failed_driver: string,
     *     queues: array<int, array{name: string, size: int, pending: int, failed: int}>,
     *     total_pending: int,
     *     has_high_backlog: bool,
     *     failed_count: int,
     *     failed_last_24h: int,
     *     affected_queues_count: int
     * }
     */
    public function getQueueMetrics(): array
    {
        $driver = (string) config('queue.default', 'sync');
        $queues = $this->getConfiguredQueues();

        $failedByQueue = [];
        $failedTotal = 0;
        $failedLast24h = 0;

        try {
            $failedByQueue = $this->failedJobsTableQuery()
                ->selectRaw('queue, COUNT(*) as cnt')
                ->groupBy('queue')
                ->pluck('cnt', 'queue')
                ->map(static fn ($cnt): int => (int) $cnt)
                ->all();

            $aggregate = $this->failedJobsTableQuery()
                ->selectRaw('COUNT(*) as total, COALESCE(SUM(CASE WHEN failed_at >= ? THEN 1 ELSE 0 END), 0) as last_24h', [now()->subDay()])
                ->first();

            $failedTotal = (int) ($aggregate->total ?? 0);
            $failedLast24h = (int) ($aggregate->last_24h ?? 0);
        } catch (Throwable) {
            $failedByQueue = [];
            $failedTotal = 0;
            $failedLast24h = 0;
        }

        $metrics = [];
        $totalPending = 0;
        $affectedQueuesCount = 0;

        foreach ($queues as $queue) {
            $size = 0;
            if (! in_array($driver, ['sync', 'null'], true)) {
                try {
                    $size = (int) Queue::connection($driver)->size($queue);
                } catch (Throwable) {
                    $size = 0;
                }
            }

            $failedForQueue = (int) ($failedByQueue[$queue] ?? 0);
            if ($failedForQueue > 0) {
                $affectedQueuesCount++;
            }

            $metrics[] = [
                'name' => $queue,
                'size' => $size,
                'pending' => $size,
                'failed' => $failedForQueue,
            ];

            $totalPending += $size;
        }

        return [
            'driver' => $driver,
            'failed_driver' => (string) config('queue.failed.driver', 'database-uuids'),
            'queues' => $metrics,
            'total_pending' => $totalPending,
            'has_high_backlog' => $totalPending > 1000,
            'failed_count' => $failedTotal,
            'failed_last_24h' => $failedLast24h,
            'affected_queues_count' => $affectedQueuesCount,
        ];
    }

    public function getFailedJobsQuery(): Builder
    {
        $driver = DB::connection($this->failedJobsConnection())->getDriverName();
        $exceptionExpr = $driver === 'sqlite' ? 'SUBSTR(exception, 1, 400)' : 'LEFT(exception, 400)';
        $payloadExpr = $driver === 'sqlite' ? 'SUBSTR(payload, 1, 500)' : 'LEFT(payload, 500)';

        return $this->failedJobsTableQuery()->select([
            'id',
            'uuid',
            'connection',
            'queue',
            'failed_at',
            DB::raw("{$exceptionExpr} as exception_preview"),
            DB::raw("{$payloadExpr} as payload_preview"),
        ]);
    }

    /**
     * @param  array{textSearch?: string, filter_queue?: string, filter_connection?: string, filter_period?: string, excluded_ids?: array<int, int|string>}  $filters
     */
    public function buildFilteredFailedJobsQuery(array $filters = []): Builder
    {
        $query = $this->getFailedJobsQuery();
        $likeOp = DB::connection($this->failedJobsConnection())->getDriverName() === 'pgsql' ? 'ilike' : 'like';

        $term = trim((string) ($filters['textSearch'] ?? ''));
        if ($term !== '') {
            $pattern = '%'.$term.'%';
            $query->where(function (Builder $q) use ($term, $pattern, $likeOp): void {
                $q->where('exception', $likeOp, $pattern)
                    ->orWhere('payload', $likeOp, $pattern)
                    ->orWhere('queue', $likeOp, $pattern)
                    ->orWhere('uuid', $likeOp, $pattern)
                    ->orWhere('connection', $likeOp, $pattern);

                if (ctype_digit($term)) {
                    $q->orWhere('id', (int) $term);
                }
            });
        }

        $queue = trim((string) ($filters['filter_queue'] ?? ''));
        if ($queue !== '') {
            $query->where('queue', $queue);
        }

        $connection = trim((string) ($filters['filter_connection'] ?? ''));
        if ($connection !== '') {
            $query->where('connection', $connection);
        }

        $period = trim((string) ($filters['filter_period'] ?? ''));
        if ($period === '1h') {
            $query->where('failed_at', '>=', now()->subHour());
        } elseif ($period === '24h') {
            $query->where('failed_at', '>=', now()->subDay());
        } elseif ($period === '7d') {
            $query->where('failed_at', '>=', now()->subDays(7));
        } elseif ($period === '30d') {
            $query->where('failed_at', '>=', now()->subDays(30));
        } elseif ($period === 'older_7d') {
            $query->where('failed_at', '<', now()->subDays(7));
        }

        if (! empty($filters['excluded_ids']) && is_array($filters['excluded_ids'])) {
            $excludedIds = array_values(array_unique(array_filter(
                array_map(static fn ($id): int => is_numeric($id) ? (int) $id : 0, $filters['excluded_ids']),
                static fn (int $id): bool => $id > 0
            )));
            if ($excludedIds !== []) {
                $query->whereNotIn('id', $excludedIds);
            }
        }

        return $query;
    }

    /**
     * @return array{job_class: string, job_short_name: string, exception_class: string, exception_summary: string}
     */
    public function extractJobMetadata(?string $payloadPreview, ?string $exceptionPreview): array
    {
        $jobClass = 'Unknown Job';
        if (is_string($payloadPreview) && $payloadPreview !== '') {
            if (preg_match('/"displayName"\s*:\s*"([^"]+)"/', $payloadPreview, $matches)) {
                $extracted = stripslashes($matches[1]);
                if ($extracted !== '') {
                    $jobClass = $extracted;
                }
            } elseif (preg_match('/"job"\s*:\s*"([^"]+)"/', $payloadPreview, $matches)) {
                $extracted = stripslashes($matches[1]);
                if ($extracted !== '') {
                    $jobClass = $extracted;
                }
            }
        }

        $jobShortName = class_basename($jobClass) ?: $jobClass;

        $exceptionText = trim((string) $exceptionPreview);
        $firstLine = 'Unknown Error';
        if ($exceptionText !== '') {
            $lines = preg_split('/\r\n|\r|\n/', $exceptionText, 2);
            $firstLine = trim((string) ($lines[0] ?? 'Unknown Error')) ?: 'Unknown Error';
        }

        $exceptionClass = 'Exception';
        $exceptionSummary = Str::limit($firstLine, 140);

        if (str_contains($firstLine, ':')) {
            [$candidateClass, $candidateMsg] = explode(':', $firstLine, 2);
            $candidateClass = trim($candidateClass);
            if ($candidateClass !== '' && ! str_contains($candidateClass, ' ')) {
                $exceptionClass = class_basename($candidateClass) ?: $candidateClass;
                $trimmedMsg = trim($candidateMsg);
                $exceptionSummary = $trimmedMsg !== '' ? Str::limit($trimmedMsg, 140) : $exceptionClass;
            }
        }

        return [
            'job_class' => $jobClass,
            'job_short_name' => $jobShortName,
            'exception_class' => $exceptionClass,
            'exception_summary' => $exceptionSummary,
        ];
    }

    /**
     * Retrieve full failed job detail with secret keys masked in decoded JSON payloads.
     *
     * @return array{
     *     id: string,
     *     uuid: string,
     *     connection: string,
     *     queue: string,
     *     failed_at: string,
     *     job_class: string,
     *     job_short_name: string,
     *     attempts: mixed,
     *     max_tries: mixed,
     *     timeout: mixed,
     *     exception: string,
     *     exception_class: string,
     *     exception_summary: string,
     *     payload_pretty: string
     * }|null
     */
    public function getFailedJobDetail(string $idOrUuid): ?array
    {
        $record = $this->findFailedJobRecord($idOrUuid);
        if (! $record) {
            return null;
        }

        $rawPayload = (string) ($record->payload ?? '');
        $decoded = json_decode($rawPayload, true);
        $meta = $this->extractJobMetadata($rawPayload, (string) ($record->exception ?? ''));

        if (is_array($decoded)) {
            $redacted = $this->queueRegistry->maskSecretsInPayload($decoded);
            $payloadPretty = (string) json_encode($redacted, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            $attempts = $decoded['attempts'] ?? null;
            $maxTries = $decoded['maxTries'] ?? ($decoded['max_tries'] ?? null);
            $timeout = $decoded['timeout'] ?? null;
        } else {
            $payloadPretty = $rawPayload !== '' ? $rawPayload : '{}';
            $attempts = null;
            $maxTries = null;
            $timeout = null;
        }

        return [
            'id' => (string) $record->id,
            'uuid' => (string) ($record->uuid ?? ''),
            'connection' => (string) ($record->connection ?? ''),
            'queue' => (string) ($record->queue ?? ''),
            'failed_at' => (string) ($record->failed_at ?? ''),
            'job_class' => $meta['job_class'],
            'job_short_name' => $meta['job_short_name'],
            'attempts' => $attempts,
            'max_tries' => $maxTries,
            'timeout' => $timeout,
            'exception' => (string) ($record->exception ?? 'Tidak ada data stack trace.'),
            'exception_class' => $meta['exception_class'],
            'exception_summary' => $meta['exception_summary'],
            'payload_pretty' => $payloadPretty,
        ];
    }

    public function findFailedJobRecord(string $idOrUuid): ?object
    {
        $needle = trim($idOrUuid);
        if ($needle === '') {
            return null;
        }

        if (ctype_digit($needle)) {
            $byId = $this->failedJobsTableQuery()->where('id', (int) $needle)->first();
            if ($byId) {
                return $byId;
            }
        }

        return $this->failedJobsTableQuery()->where('uuid', $needle)->first();
    }

    public function resolveFailerIdentifier(object $record): string
    {
        if ($this->isUuidDriver() && ! empty($record->uuid)) {
            return (string) $record->uuid;
        }

        return (string) $record->id;
    }

    public function retryJob(string $idOrUuid): bool
    {
        $record = $this->findFailedJobRecord($idOrUuid);
        if (! $record) {
            return false;
        }

        return $this->retryJobRecord($record);
    }

    public function retryJobRecord(object $record): bool
    {
        $identifier = $this->resolveFailerIdentifier($record);
        if ($identifier === '') {
            return false;
        }

        try {
            Artisan::call('queue:retry', ['id' => [$identifier]]);

            return ! $this->failedJobsTableQuery()->where('id', $record->id)->exists();
        } catch (Throwable) {
            return false;
        }
    }

    public function deleteJob(string $idOrUuid): bool
    {
        $record = $this->findFailedJobRecord($idOrUuid);
        if (! $record) {
            return false;
        }

        $identifier = $this->resolveFailerIdentifier($record);

        try {
            $forgotten = (bool) app('queue.failer')->forget($identifier);
            if ($forgotten) {
                return true;
            }

            return $this->failedJobsTableQuery()->where('id', $record->id)->delete() > 0;
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * @param  array<int, int|string>  $ids
     */
    public function deleteJobsByIds(array $ids): int
    {
        $cleanIds = array_values(array_unique(array_filter(
            array_map(static fn ($id): int => is_numeric($id) ? (int) $id : 0, $ids),
            static fn (int $id): bool => $id > 0
        )));

        if ($cleanIds === []) {
            return 0;
        }

        return $this->failedJobsTableQuery()->whereIn('id', $cleanIds)->delete();
    }

    public function retryAll(): bool
    {
        try {
            Artisan::call('queue:retry', ['id' => 'all']);

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    public function flushFailedJobs(): bool
    {
        try {
            Artisan::call('queue:flush');

            return true;
        } catch (Throwable) {
            return false;
        }
    }
}
