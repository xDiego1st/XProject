<?php

declare(strict_types=1);

namespace App\Jobs\Tracked;

use App\Extensions\ImportExport\Enums\ImportJobStatus;
use App\Extensions\ImportExport\Models\ImportJob;
use App\Extensions\ImportExport\Services\ImportAdapterRegistry;
use App\Extensions\ImportExport\Services\ValidationAndDeduplicationEngine;
use App\Models\User;
use App\Platform\TaskQueue\AbortIfTaskCancelled;
use App\Platform\TaskQueue\TrackedJob;
use Throwable;

class PrepareImportStagingJob extends TrackedJob
{
    public int $tries = 1;

    public int $timeout = 1200;

    /**
     * @param  array<string, array<string, mixed>>  $mappingsByCol
     * @param  array<string, mixed>  $meta
     */
    public function __construct(
        public int $importJobId,
        public int $actorUserId,
        public array $mappingsByCol,
        string $token = '',
        array $meta = []
    ) {
        parent::__construct($token, $meta);
        $this->onQueue('bulk');
    }

    public function handle(
        ValidationAndDeduplicationEngine $validationEngine,
        ImportAdapterRegistry $adapterRegistry
    ): void {
        @ini_set('memory_limit', '1024M');

        $job = ImportJob::with('files')->find($this->importJobId);
        $actor = User::find($this->actorUserId);

        if (! $job || ! $actor) {
            if ($this->token !== '') {
                $this->progressFail($this->token, 'Sesi import atau pengguna pengimpor tidak ditemukan.');
            }

            return;
        }

        $adapter = $adapterRegistry->resolve($job->adapter_key);
        $auth = $adapter->authorizeAccess($actor);
        if ($auth->denied()) {
            $job->update([
                'status' => ImportJobStatus::Failed->value,
                'error_message' => $auth->message() ?: 'Akses ditolak.',
            ]);
            if ($this->token !== '') {
                $this->progressFail($this->token, $auth->message() ?: 'Akses ditolak.');
            }

            return;
        }

        $estimatedRows = max(1, (int) $job->files->sum(static function ($f): int {
            $sum = 0;
            foreach ($f->sheets_metadata as $s) {
                if (! empty($s['selected'])) {
                    $sum += max(0, (int) ($s['total_rows'] ?? 0));
                }
            }

            return $sum;
        }));

        if ($this->token !== '') {
            $this->progressInit($this->token, $estimatedRows, [
                'title' => $this->meta['title'] ?? "Validasi & Pratinjau: {$adapter->entityLabel()}",
                'message' => 'Memproses normalisasi, validasi, dan deduplikasi baris...',
            ]);
        }

        try {
            $lastProcessed = 0;
            $stats = $validationEngine->buildStagingForJob(
                job: $job,
                actor: $actor,
                mappingsByCol: $this->mappingsByCol,
                onProgress: function (int $processedSoFar) use (&$lastProcessed): void {
                    if ($this->token !== '') {
                        $this->checkCancelled();
                    }

                    $delta = max(0, $processedSoFar - $lastProcessed);
                    $lastProcessed = $processedSoFar;
                    if ($delta > 0 && $this->token !== '') {
                        $this->progressTick($this->token, $delta, "Memvalidasi {$processedSoFar} baris...");
                    }
                }
            );

            if ($this->token !== '') {
                $this->progressDone(
                    $this->token,
                    sprintf(
                        'Pratinjau siap: %d baris diproses (%d valid, %d error, %d perlu rekonsiliasi).',
                        $stats['total_rows'] ?? 0,
                        $stats['valid'] ?? 0,
                        $stats['error'] ?? 0,
                        $stats['lookup_issues'] ?? 0
                    )
                );
            }
        } catch (AbortIfTaskCancelled $e) {
            $job->update([
                'status' => ImportJobStatus::Cancelled->value,
            ]);

            throw $e;
        } catch (Throwable $e) {
            $job->update([
                'status' => ImportJobStatus::Failed->value,
                'error_message' => $e->getMessage(),
            ]);
            if ($this->token !== '') {
                $this->progressFail($this->token, 'Gagal memproses pratinjau: '.$e->getMessage());
            }
            throw $e;
        }
    }
}
