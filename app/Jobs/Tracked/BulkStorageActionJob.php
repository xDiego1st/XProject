<?php

declare(strict_types=1);

namespace App\Jobs\Tracked;

use App\Models\ScheduledTaskLog;
use App\Models\StorageOrphanedFile;
use App\Models\StorageQuarantinedFile;
use App\Models\StorageUnusedAsset;
use App\Models\User;
use App\Platform\Audit\SystemAuditLog;
use App\Platform\Audit\UnifiedAuditLogger;
use App\Platform\TaskQueue\AbortIfTaskCancelled;
use App\Services\System\StorageService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Schema;
use Throwable;

class BulkStorageActionJob extends TrackedJob implements ShouldQueue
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
        'quarantine',
        'whitelist',
        'delete_permanent',
        'restore_quarantine',
        'purge_quarantine',
        'quarantine_unused',
        'delete_permanent_unused',
        'whitelist_unused',
    ];

    /**
     * @param  array<int, int|string>  $ids
     * @param  array<string, mixed>  $filterCriteria
     * @param  array<string, mixed>  $meta
     */
    public function __construct(
        public string $action,
        public array $ids = [],
        public bool $isAllMatching = false,
        public array $filterCriteria = [],
        public int $retentionDays = 14,
        public int $actorId = 0,
        string $token = '',
        array $meta = [],
    ) {
        parent::__construct($token, $meta);
    }

    public function handle(StorageService $service): void
    {
        $startMicro = microtime(true);
        $startedAt = now();
        $chunkSize = 100;

        if (! in_array($this->action, self::ALLOWED_ACTIONS, true)) {
            $this->progressFail($this->token, "Aksi Storage Center '{$this->action}' tidak dikenali.");

            return;
        }

        $excludedIds = array_values(array_unique(array_filter(
            array_map('strval', (array) ($this->filterCriteria['excluded_ids'] ?? [])),
            static fn (string $v): bool => $v !== ''
        )));

        $selectedIds = array_values(array_unique(array_filter(
            array_map('strval', $this->ids),
            static fn (string $v): bool => $v !== ''
        )));

        $scope = $this->isAllMatching ? 'all_matching' : 'selected';
        $total = $this->isAllMatching
            ? $this->countMatchingRecords($service, $excludedIds)
            : count($selectedIds);

        $actionLabel = $this->resolveActionLabel();

        $this->progressInit($this->token, max(1, $total), [
            'title' => $this->meta['title'] ?? "Scheduler Task V.1.0: {$actionLabel}",
            'message' => $total > 0
                ? "Memulai '{$actionLabel}' untuk {$total} berkas..."
                : 'Tidak ada berkas yang cocok untuk diproses.',
        ]);

        if (Schema::hasTable('scheduled_task_logs')) {
            ScheduledTaskLog::create([
                'command_name' => "storage:bulk-{$this->action} --scope={$scope} --total={$total}",
                'status' => 'pending',
                'duration_ms' => 0,
                'output_excerpt' => "Scheduler Task V.1.0: Memulai '{$actionLabel}' untuk {$total} berkas (scope: {$scope}).",
                'started_at' => $startedAt,
            ]);
        }

        if ($total === 0) {
            $summary = "Selesai: Tidak ada berkas yang perlu diproses untuk aksi '{$actionLabel}'.";
            $this->progressDone($this->token, $summary);

            if (Schema::hasTable('scheduled_task_logs')) {
                ScheduledTaskLog::create([
                    'command_name' => "storage:bulk-{$this->action} --scope={$scope} --total=0",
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
        $failed = 0;

        try {
            if ($this->isAllMatching) {
                [$processed, $succeeded, $failed] = $this->processAllMatching($service, $excludedIds, $chunkSize, $total, $actionLabel);
            } else {
                foreach (array_chunk($selectedIds, $chunkSize) as $chunkIds) {
                    AbortIfTaskCancelled::check($this->token);

                    [$chunkSucceeded, $chunkFailed] = $this->executeChunk($service, $chunkIds);
                    $succeeded += $chunkSucceeded;
                    $failed += $chunkFailed;
                    $processed += count($chunkIds);

                    $this->progressTick(
                        $this->token,
                        count($chunkIds),
                        "{$actionLabel}: {$processed}/{$total} berkas diproses..."
                    );
                }
            }

            $durationSec = round(microtime(true) - $startMicro, 2);
            $durationMs = (int) round((microtime(true) - $startMicro) * 1000);
            $status = ($failed > 0 && $succeeded === 0) ? 'failed' : 'success';
            $summary = "{$actionLabel} selesai: {$succeeded} berhasil, {$failed} gagal dari {$processed} berkas ({$durationSec}s).";

            $this->progressDone($this->token, $summary);

            if (Schema::hasTable('scheduled_task_logs')) {
                ScheduledTaskLog::create([
                    'command_name' => "storage:bulk-{$this->action} --scope={$scope} --total={$total}",
                    'status' => $status,
                    'duration_ms' => $durationMs,
                    'exit_code' => $status === 'success' ? 0 : 1,
                    'output_excerpt' => $summary,
                    'started_at' => $startedAt,
                    'finished_at' => now(),
                ]);
            }

            $this->recordAudit($scope, $total, $succeeded, $failed, $durationSec, $status);
        } catch (AbortIfTaskCancelled $e) {
            throw $e;
        } catch (Throwable $e) {
            $durationSec = round(microtime(true) - $startMicro, 2);
            $durationMs = (int) round((microtime(true) - $startMicro) * 1000);
            $this->progressFail($this->token, $e->getMessage());

            if (Schema::hasTable('scheduled_task_logs')) {
                ScheduledTaskLog::create([
                    'command_name' => "storage:bulk-{$this->action} --scope={$scope} --total={$total}",
                    'status' => 'failed',
                    'duration_ms' => $durationMs,
                    'exit_code' => 1,
                    'output_excerpt' => 'Galat: '.$e->getMessage(),
                    'started_at' => $startedAt,
                    'finished_at' => now(),
                ]);
            }

            $this->recordAudit($scope, $total, $succeeded, $failed, $durationSec, 'failed', $e->getMessage());
        }
    }

    /**
     * @param  array<int, string>  $excludedIds
     */
    private function countMatchingRecords(StorageService $service, array $excludedIds): int
    {
        if (in_array($this->action, ['quarantine', 'whitelist', 'delete_permanent'], true)) {
            if (Schema::hasTable('storage_orphaned_files')) {
                return (clone $this->buildOrphanedQuery($excludedIds))->count();
            }

            return count($this->getFilteredOrphanedJsonIds($service, $excludedIds));
        }

        if (in_array($this->action, ['restore_quarantine', 'purge_quarantine'], true)) {
            if (! Schema::hasTable('storage_quarantined_files')) {
                return 0;
            }

            return (clone $this->buildQuarantineQuery($excludedIds))->count();
        }

        if (in_array($this->action, ['quarantine_unused', 'delete_permanent_unused', 'whitelist_unused'], true)) {
            if (! Schema::hasTable('storage_unused_assets')) {
                return 0;
            }

            return (clone $this->buildUnusedAssetsQuery($excludedIds))->count();
        }

        return 0;
    }

    /**
     * @param  array<int, string>  $excludedIds
     * @return array{0: int, 1: int, 2: int}
     */
    private function processAllMatching(
        StorageService $service,
        array $excludedIds,
        int $chunkSize,
        int $total,
        string $actionLabel
    ): array {
        $processed = 0;
        $succeeded = 0;
        $failed = 0;

        if (in_array($this->action, ['quarantine', 'whitelist', 'delete_permanent'], true)) {
            if (Schema::hasTable('storage_orphaned_files')) {
                $baseQuery = $this->buildOrphanedQuery($excludedIds);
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
                        ->map(static fn ($id): string => (string) $id)
                        ->all();

                    if ($chunkIds === []) {
                        break;
                    }

                    $lastId = (int) end($chunkIds);
                    [$chunkSucceeded, $chunkFailed] = $this->executeChunk($service, $chunkIds);
                    $succeeded += $chunkSucceeded;
                    $failed += $chunkFailed;
                    $processed += count($chunkIds);

                    $this->progressTick($this->token, count($chunkIds), "{$actionLabel}: {$processed}/{$total} berkas diproses...");
                }
            } else {
                $matchingIds = $this->getFilteredOrphanedJsonIds($service, $excludedIds);
                foreach (array_chunk($matchingIds, $chunkSize) as $chunkIds) {
                    AbortIfTaskCancelled::check($this->token);

                    [$chunkSucceeded, $chunkFailed] = $this->executeChunk($service, $chunkIds);
                    $succeeded += $chunkSucceeded;
                    $failed += $chunkFailed;
                    $processed += count($chunkIds);

                    $this->progressTick($this->token, count($chunkIds), "{$actionLabel}: {$processed}/{$total} berkas diproses...");
                }
            }

            return [$processed, $succeeded, $failed];
        }

        $baseQuery = null;
        if (in_array($this->action, ['restore_quarantine', 'purge_quarantine'], true) && Schema::hasTable('storage_quarantined_files')) {
            $baseQuery = $this->buildQuarantineQuery($excludedIds);
        } elseif (in_array($this->action, ['quarantine_unused', 'delete_permanent_unused', 'whitelist_unused'], true) && Schema::hasTable('storage_unused_assets')) {
            $baseQuery = $this->buildUnusedAssetsQuery($excludedIds);
        }

        if ($baseQuery === null) {
            return [0, 0, 0];
        }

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
                ->map(static fn ($id): string => (string) $id)
                ->all();

            if ($chunkIds === []) {
                break;
            }

            $lastId = (int) end($chunkIds);
            [$chunkSucceeded, $chunkFailed] = $this->executeChunk($service, $chunkIds);
            $succeeded += $chunkSucceeded;
            $failed += $chunkFailed;
            $processed += count($chunkIds);

            $this->progressTick($this->token, count($chunkIds), "{$actionLabel}: {$processed}/{$total} berkas diproses...");
        }

        return [$processed, $succeeded, $failed];
    }

    /**
     * @param  array<int, string>  $chunkIds
     * @return array{0: int, 1: int}
     */
    private function executeChunk(StorageService $service, array $chunkIds): array
    {
        $actorId = $this->actorId > 0 ? $this->actorId : null;
        $totalInChunk = count($chunkIds);

        if ($this->action === 'quarantine') {
            $result = $service->quarantineOrphanedFiles($chunkIds, $this->retentionDays, $actorId);
            $succeeded = (int) ($result['count'] ?? 0);

            return [$succeeded, max(0, $totalInChunk - $succeeded)];
        }

        if ($this->action === 'whitelist') {
            $succeeded = $service->whitelistOrphanedFiles($chunkIds, $actorId);

            return [$succeeded, max(0, $totalInChunk - $succeeded)];
        }

        if ($this->action === 'delete_permanent') {
            $succeeded = $service->deleteOrphanedFilesPermanently($chunkIds);

            return [$succeeded, max(0, $totalInChunk - $succeeded)];
        }

        if ($this->action === 'restore_quarantine') {
            $succeeded = 0;
            $failed = 0;

            foreach ($chunkIds as $id) {
                AbortIfTaskCancelled::check($this->token);

                try {
                    if (is_numeric($id) && $service->restoreQuarantinedFile((int) $id)) {
                        $succeeded++;
                    } else {
                        $failed++;
                    }
                } catch (Throwable) {
                    $failed++;
                }
            }

            return [$succeeded, $failed];
        }

        if ($this->action === 'purge_quarantine') {
            $succeeded = 0;
            $failed = 0;

            foreach ($chunkIds as $id) {
                AbortIfTaskCancelled::check($this->token);

                try {
                    if (is_numeric($id) && $service->purgeQuarantinedFile((int) $id)) {
                        $succeeded++;
                    } else {
                        $failed++;
                    }
                } catch (Throwable) {
                    $failed++;
                }
            }

            return [$succeeded, $failed];
        }

        $intIds = array_values(array_filter(array_map(
            static fn (string $id): int => is_numeric($id) ? (int) $id : 0,
            $chunkIds
        ), static fn (int $id): bool => $id > 0));

        if ($this->action === 'quarantine_unused') {
            $succeeded = $service->quarantineUnusedAssets($intIds);

            return [$succeeded, max(0, $totalInChunk - $succeeded)];
        }

        if ($this->action === 'delete_permanent_unused') {
            $succeeded = $service->deleteUnusedAssetsPermanently($intIds);

            return [$succeeded, max(0, $totalInChunk - $succeeded)];
        }

        if ($this->action === 'whitelist_unused') {
            $succeeded = 0;
            $failed = 0;

            foreach ($intIds as $id) {
                AbortIfTaskCancelled::check($this->token);

                try {
                    if ($service->whitelistUnusedAsset($id, 'Whitelist Massal Template')) {
                        $succeeded++;
                    } else {
                        $failed++;
                    }
                } catch (Throwable) {
                    $failed++;
                }
            }

            return [$succeeded, $failed];
        }

        return [0, $totalInChunk];
    }

    /**
     * @param  array<int, string>  $excludedIds
     * @return array<int, string>
     */
    private function getFilteredOrphanedJsonIds(StorageService $service, array $excludedIds): array
    {
        $excludedMap = array_flip($excludedIds);
        $search = strtolower(trim((string) ($this->filterCriteria['searchOrphaned'] ?? '')));
        $extFilter = strtolower(trim((string) ($this->filterCriteria['filterExtension'] ?? '')));
        $sizeRange = (string) ($this->filterCriteria['filterSizeRange'] ?? '');

        return $service->getDetectedOrphanedItems()
            ->filter(function (array $row) use ($excludedMap, $search, $extFilter, $sizeRange): bool {
                $id = (string) ($row['id'] ?? '');
                if ($id === '' || isset($excludedMap[$id])) {
                    return false;
                }

                if ($search !== '') {
                    $haystack = strtolower(($row['file_name'] ?? '').' '.($row['file_path'] ?? ''));
                    if (! str_contains($haystack, $search)) {
                        return false;
                    }
                }

                if ($extFilter !== '' && strtolower((string) ($row['file_extension'] ?? '')) !== $extFilter) {
                    return false;
                }

                $size = (int) ($row['file_size'] ?? 0);
                if ($sizeRange === '<1mb' && $size >= 1048576) {
                    return false;
                }
                if ($sizeRange === '1-10mb' && ($size < 1048576 || $size > 10485760)) {
                    return false;
                }
                if ($sizeRange === '>10mb' && $size <= 10485760) {
                    return false;
                }

                return true;
            })
            ->map(static fn (array $row): string => (string) $row['id'])
            ->values()
            ->all();
    }

    /**
     * @param  array<int, string>  $excludedIds
     */
    private function buildOrphanedQuery(array $excludedIds): Builder
    {
        $query = StorageOrphanedFile::query()->where('status', 'detected');
        $intExcluded = array_values(array_filter(array_map(
            static fn (string $id): int => is_numeric($id) ? (int) $id : 0,
            $excludedIds
        ), static fn (int $id): bool => $id > 0));

        if ($intExcluded !== []) {
            $query->whereNotIn('id', $intExcluded);
        }

        $search = trim((string) ($this->filterCriteria['searchOrphaned'] ?? ''));
        if ($search !== '') {
            $likeOp = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $term = '%'.$search.'%';
            $query->where(function (Builder $q) use ($likeOp, $term): void {
                $q->where('file_name', $likeOp, $term)
                    ->orWhere('file_path', $likeOp, $term);
            });
        }

        $ext = strtolower(trim((string) ($this->filterCriteria['filterExtension'] ?? '')));
        if ($ext !== '') {
            $query->whereRaw('LOWER(file_extension) = ?', [$ext]);
        }

        $sizeRange = (string) ($this->filterCriteria['filterSizeRange'] ?? '');
        if ($sizeRange === '<1mb') {
            $query->where('file_size', '<', 1048576);
        } elseif ($sizeRange === '1-10mb') {
            $query->whereBetween('file_size', [1048576, 10485760]);
        } elseif ($sizeRange === '>10mb') {
            $query->where('file_size', '>', 10485760);
        }

        return $query;
    }

    /**
     * @param  array<int, string>  $excludedIds
     */
    private function buildQuarantineQuery(array $excludedIds): Builder
    {
        $query = StorageQuarantinedFile::query()->where('status', 'active');
        $intExcluded = array_values(array_filter(array_map(
            static fn (string $id): int => is_numeric($id) ? (int) $id : 0,
            $excludedIds
        ), static fn (int $id): bool => $id > 0));

        if ($intExcluded !== []) {
            $query->whereNotIn('id', $intExcluded);
        }

        $search = trim((string) ($this->filterCriteria['searchQuarantine'] ?? ''));
        if ($search !== '') {
            $likeOp = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $term = '%'.$search.'%';
            $query->where(function (Builder $q) use ($likeOp, $term): void {
                $q->where('file_name', $likeOp, $term)
                    ->orWhere('original_path', $likeOp, $term);
            });
        }

        return $query;
    }

    /**
     * @param  array<int, string>  $excludedIds
     */
    private function buildUnusedAssetsQuery(array $excludedIds): Builder
    {
        $query = StorageUnusedAsset::query()->where('status', 'detected');
        $intExcluded = array_values(array_filter(array_map(
            static fn (string $id): int => is_numeric($id) ? (int) $id : 0,
            $excludedIds
        ), static fn (int $id): bool => $id > 0));

        if ($intExcluded !== []) {
            $query->whereNotIn('id', $intExcluded);
        }

        $search = trim((string) ($this->filterCriteria['searchUnused'] ?? ''));
        if ($search !== '') {
            $likeOp = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $term = '%'.$search.'%';
            $query->where(function (Builder $q) use ($likeOp, $term): void {
                $q->where('filename', $likeOp, $term)
                    ->orWhere('relative_path', $likeOp, $term);
            });
        }

        $dir = (string) ($this->filterCriteria['filterUnusedDir'] ?? '');
        if ($dir !== '') {
            $query->where('directory_group', $dir);
        }

        $ext = strtolower(trim((string) ($this->filterCriteria['filterUnusedExt'] ?? '')));
        if ($ext !== '') {
            $query->where('extension', $ext);
        }

        $sizeRange = (string) ($this->filterCriteria['filterUnusedSize'] ?? '');
        if ($sizeRange === '<50kb') {
            $query->where('size_bytes', '<', 51200);
        } elseif ($sizeRange === '50-500kb') {
            $query->whereBetween('size_bytes', [51200, 512000]);
        } elseif ($sizeRange === '>500kb') {
            $query->where('size_bytes', '>', 512000);
        } elseif ($sizeRange === '>1mb') {
            $query->where('size_bytes', '>', 1048576);
        }

        return $query;
    }

    private function resolveActionLabel(): string
    {
        return match ($this->action) {
            'quarantine' => 'Karantina Berkas Hantu',
            'whitelist' => 'Whitelist Berkas Hantu',
            'delete_permanent' => 'Hapus Permanen Berkas Hantu',
            'restore_quarantine' => 'Pulihkan Berkas Karantina',
            'purge_quarantine' => 'Purge Berkas Karantina',
            'quarantine_unused' => 'Karantina Aset Template',
            'delete_permanent_unused' => 'Hapus Permanen Aset Template',
            'whitelist_unused' => 'Whitelist Aset Template',
            default => 'Aksi Massal Storage',
        };
    }

    private function recordAudit(
        string $scope,
        int $total,
        int $succeeded,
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
                action: 'STORAGE_BULK_'.strtoupper($this->action),
                subject: ['type' => 'StorageCenter', 'id' => $scope, 'label' => $this->resolveActionLabel()],
                metadata: [
                    'action' => $this->action,
                    'scope' => $scope,
                    'total' => $total,
                    'succeeded' => $succeeded,
                    'failed' => $failed,
                    'duration_sec' => $duration,
                    'filters' => $this->filterCriteria,
                    'error' => $error,
                ],
                module: 'storage_center',
                status: $status,
                severity: $status === 'failed' ? 'error' : 'info',
                actor: $actor
            );
        } catch (Throwable) {
            // Non-blocking audit log
        }
    }
}
