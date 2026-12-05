<?php

declare(strict_types=1);

namespace App\Jobs\Tracked;

use App\Extensions\ImportExport\Enums\ImportJobStatus;
use App\Extensions\ImportExport\Models\ImportJob;
use App\Extensions\ImportExport\Services\ImportAdapterRegistry;
use App\Extensions\ImportExport\Services\ImportExecutionService;
use App\Models\ScheduledTaskLog;
use App\Models\User;
use App\Platform\TaskQueue\AbortIfTaskCancelled;
use App\Platform\TaskQueue\TrackedJob;
use Illuminate\Support\Facades\Schema;
use Throwable;

class ExecuteGenericImportJob extends TrackedJob
{
    public int $tries = 1;

    public int $timeout = 1800;

    /**
     * @param  array<string, mixed>  $meta
     * @param  array<string, mixed>|null  $resumeState
     */
    public function __construct(
        public int $importJobId,
        public int $actorUserId,
        string $token = '',
        array $meta = [],
        public ?array $resumeState = null,
        public int $softTimeBudgetSeconds = 420
    ) {
        parent::__construct($token, $meta);
        $this->onQueue('bulk');
    }

    public function handle(
        ImportExecutionService $executionService,
        ImportAdapterRegistry $adapterRegistry
    ): void {
        @ini_set('memory_limit', '1024M');

        $startMicro = microtime(true);
        $isContinuation = is_array($this->resumeState) && $this->resumeState !== [];
        $sliceNumber = $isContinuation ? ((int) ($this->resumeState['slice_number'] ?? 1) + 1) : 1;

        $job = ImportJob::find($this->importJobId);
        $actor = User::find($this->actorUserId);

        if (! $job || ! $actor) {
            if ($this->token !== '') {
                $this->progressFail($this->token, 'Sesi import atau akun pengimpor tidak ditemukan.');
            }

            return;
        }

        $adapter = $adapterRegistry->resolve($job->adapter_key);
        $totalRows = max(1, (int) ($job->summary_stats['total_rows'] ?? $job->stagingRows()->count()));

        if ($this->token !== '') {
            if (! $isContinuation) {
                $this->progressInit($this->token, $totalRows, [
                    'title' => $this->meta['title'] ?? "Import {$adapter->entityLabel()}",
                    'message' => "Memulai eksekusi {$totalRows} baris ke {$adapter->entityLabel()}...",
                    'import_job_uuid' => $job->job_uuid,
                ]);
            } else {
                $this->progressMessage(
                    $this->token,
                    "Melanjutkan eksekusi import tahap #{$sliceNumber} ({$adapter->entityLabel()})..."
                );
            }
        }

        if (! $isContinuation && Schema::hasTable('scheduled_task_logs')) {
            ScheduledTaskLog::create([
                'command_name' => "generic-import:execute --adapter={$job->adapter_key} --job={$job->job_uuid}",
                'status' => 'pending',
                'duration_ms' => 0,
                'output_excerpt' => "Scheduler Task V.1.0: Memulai eksekusi import {$adapter->entityLabel()} ({$totalRows} baris, strategi: {$job->strategy}).",
                'started_at' => now(),
            ]);
        }

        try {
            $result = $executionService->executeJob(
                job: $job,
                actor: $actor,
                onChunkProcessed: function (int $count) use ($adapter): void {
                    if ($this->token !== '') {
                        $this->progressTick($this->token, $count, "Menyimpan batch data {$adapter->entityLabel()}...");
                    }
                },
                shouldCancel: fn (): bool => $this->token !== '' && $this->isProgressCancelled($this->token),
                softTimeBudgetSeconds: $this->softTimeBudgetSeconds
            );

            if ($result['paused']) {
                $nextJob = new self(
                    importJobId: $this->importJobId,
                    actorUserId: $this->actorUserId,
                    token: $this->token,
                    meta: $this->meta,
                    resumeState: ['slice_number' => $sliceNumber],
                    softTimeBudgetSeconds: $this->softTimeBudgetSeconds
                );
                $nextJob->onQueue('bulk');
                dispatch($nextJob);

                return;
            }

            $summaryMsg = sprintf(
                'Selesai: %d baru, %d diperbarui, %d dilewati, %d gagal.',
                $result['inserted'],
                $result['updated'],
                $result['skipped'],
                $result['failed']
            );

            if ($this->token !== '') {
                $this->progressDone($this->token, $summaryMsg);
            }

            if (Schema::hasTable('scheduled_task_logs')) {
                ScheduledTaskLog::create([
                    'command_name' => "generic-import:execute --adapter={$job->adapter_key} --job={$job->job_uuid}",
                    'status' => 'success',
                    'duration_ms' => (int) round((microtime(true) - $startMicro) * 1000),
                    'exit_code' => 0,
                    'output_excerpt' => "Generic Import Engine ({$adapter->entityLabel()}): {$summaryMsg}",
                    'finished_at' => now(),
                ]);
            }
        } catch (AbortIfTaskCancelled) {
            $job->update([
                'status' => ImportJobStatus::Cancelled->value,
                'completed_at' => now(),
            ]);
        } catch (Throwable $e) {
            $job->update([
                'status' => ImportJobStatus::Failed->value,
                'error_message' => $e->getMessage(),
                'completed_at' => now(),
            ]);

            if ($this->token !== '') {
                $this->progressFail($this->token, $e->getMessage());
            }

            if (Schema::hasTable('scheduled_task_logs')) {
                ScheduledTaskLog::create([
                    'command_name' => "generic-import:execute --adapter={$job->adapter_key} --job={$job->job_uuid}",
                    'status' => 'failed',
                    'duration_ms' => (int) round((microtime(true) - $startMicro) * 1000),
                    'exit_code' => 1,
                    'output_excerpt' => 'Generic Import Engine Error: '.$e->getMessage(),
                    'finished_at' => now(),
                ]);
            }

            throw $e;
        }
    }
}
