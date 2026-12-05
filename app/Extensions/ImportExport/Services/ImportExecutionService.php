<?php

declare(strict_types=1);

namespace App\Extensions\ImportExport\Services;

use App\Extensions\ImportExport\Adapters\AbstractImportAdapter;
use App\Extensions\ImportExport\DTO\ImportContext;
use App\Extensions\ImportExport\Enums\ImportJobStatus;
use App\Extensions\ImportExport\Enums\StagingRowStatus;
use App\Extensions\ImportExport\Models\ImportJob;
use App\Extensions\ImportExport\Models\ImportStagingRow;
use App\Models\User;
use App\Platform\Audit\SystemAuditLog;
use App\Platform\Audit\UnifiedAuditLogger;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class ImportExecutionService
{
    public function __construct(
        private readonly ImportAdapterRegistry $adapterRegistry,
        private readonly ValidationAndDeduplicationEngine $validationEngine,
        private readonly ImportReportExportService $reportExporter,
    ) {}

    /**
     * @return array{
     *     paused: bool,
     *     status: string,
     *     processed_this_slice: int,
     *     inserted: int,
     *     updated: int,
     *     skipped: int,
     *     failed: int,
     *     error_report_path: ?string
     * }
     */
    public function executeJob(
        ImportJob $job,
        User $actor,
        ?callable $onChunkProcessed = null,
        ?callable $shouldCancel = null,
        int $softTimeBudgetSeconds = 420
    ): array {
        $lock = Cache::lock("generic-import:exec:{$job->job_uuid}", 600);
        if (! $lock->get()) {
            throw new RuntimeException('Proses impor untuk sesi ini sedang berjalan di worker lain.');
        }

        $startMicro = microtime(true);

        try {
            $adapter = $this->adapterRegistry->resolve($job->adapter_key);

            // 1. Zero-Trust re-authorization at execution time
            $authResp = $adapter->authorizeAccess($actor);
            if ($authResp->denied()) {
                $msg = $authResp->message() ?: 'Akses ditolak saat eksekusi import.';
                $job->status = ImportJobStatus::Failed->value;
                $job->error_message = $msg;
                $job->completed_at = now();
                $job->save();

                throw new RuntimeException($msg);
            }

            // 2. Schema Fingerprint Drift Protection
            $currentFingerprint = $adapter->fieldSchema()->fingerprint();
            if ($job->schema_fingerprint !== '' && $job->schema_fingerprint !== $currentFingerprint) {
                $msg = 'SCHEMA_DRIFT_DETECTED: Skema entitas telah berubah sejak pratinjau dibuat. Silakan validasi ulang sebelum menjalankan impor.';
                $job->status = ImportJobStatus::Failed->value;
                $job->error_message = $msg;
                $job->completed_at = now();
                $job->save();

                throw new RuntimeException($msg);
            }

            $job->mergeMeta([
                'is_dry_run' => false,
                'started_at' => $job->started_at?->toIso8601String() ?? now()->toIso8601String(),
            ]);
            $job->status = ImportJobStatus::Executing->value;
            $job->error_message = null;
            $job->save();

            $ctx = $this->validationEngine->buildContextForJob($job, $actor);
            $chunkSize = 500;
            $processedThisSlice = 0;
            $paused = false;

            if ($job->strict_atomic) {
                $this->executeStrictAtomic($job, $adapter, $ctx, $processedThisSlice, $onChunkProcessed);
            } else {
                $lastId = 0;

                while (true) {
                    if ($shouldCancel !== null && $shouldCancel()) {
                        $job->status = ImportJobStatus::Cancelled->value;
                        $job->completed_at = now();
                        $job->save();
                        break;
                    }

                    $rows = ImportStagingRow::query()
                        ->where('import_job_id', $job->id)
                        ->whereNotIn('validation_status', [
                            StagingRowStatus::Imported->value,
                            StagingRowStatus::Failed->value,
                            StagingRowStatus::Skipped->value,
                        ])
                        ->where('id', '>', $lastId)
                        ->orderBy('id')
                        ->limit($chunkSize)
                        ->get();

                    if ($rows->isEmpty()) {
                        break;
                    }

                    $lastId = (int) $rows->last()->id;
                    $this->executeChunkNonAtomic($rows, $adapter, $ctx);
                    $processedThisSlice += $rows->count();

                    if ($onChunkProcessed !== null) {
                        $onChunkProcessed($rows->count());
                    }

                    if ($softTimeBudgetSeconds > 0 && (microtime(true) - $startMicro) >= $softTimeBudgetSeconds) {
                        $hasMore = ImportStagingRow::query()
                            ->where('import_job_id', $job->id)
                            ->whereNotIn('validation_status', [
                                StagingRowStatus::Imported->value,
                                StagingRowStatus::Failed->value,
                                StagingRowStatus::Skipped->value,
                            ])
                            ->exists();

                        if ($hasMore) {
                            $paused = true;
                            $job->status = ImportJobStatus::PausedSlice->value;
                            $job->save();
                            break;
                        }
                    }
                }
            }

            if ($paused) {
                $stats = $this->validationEngine->recalculateJobSummary($job);
                $job->mergeMeta(['summary_stats' => $stats]);
                $job->processed_rows = (int) $job->processed_rows + $processedThisSlice;
                $job->save();

                return [
                    'paused' => true,
                    'status' => ImportJobStatus::PausedSlice->value,
                    'processed_this_slice' => $processedThisSlice,
                    'inserted' => (int) ($stats['inserted'] ?? 0),
                    'updated' => (int) ($stats['updated'] ?? 0),
                    'skipped' => (int) ($stats['skipped'] ?? 0),
                    'failed' => (int) ($stats['failed'] ?? 0),
                    'error_report_path' => $job->error_report_path,
                ];
            }

            // Cross-DB secret scrubbing before finalizing
            $this->scrubSecretsFromStaging($job);
            $adapter->afterJobComplete($job, $ctx);

            $stats = $this->validationEngine->recalculateJobSummary($job);
            $errorReportPath = null;
            if (($stats['failed'] ?? 0) > 0 || ($stats['error'] ?? 0) > 0 || ($stats['conflict'] ?? 0) > 0) {
                $errorReportPath = $this->reportExporter->generateErrorReport($job);
            }

            $finalStatus = $job->status === ImportJobStatus::Cancelled->value
                ? ImportJobStatus::Cancelled->value
                : ((($stats['failed'] ?? 0) > 0 || ($stats['error'] ?? 0) > 0)
                    ? ImportJobStatus::CompletedWithErrors->value
                    : ImportJobStatus::Completed->value);

            $durationMs = (int) round((microtime(true) - $startMicro) * 1000);
            $job->mergeMeta([
                'summary_stats' => $stats,
                'error_report_path' => $errorReportPath,
                'duration_ms' => ((int) ($job->duration_ms ?? 0)) + $durationMs,
            ]);
            $job->status = $finalStatus;
            $job->total_rows = (int) ($stats['total_rows'] ?? 0);
            $job->valid_rows = (int) ($stats['inserted'] ?? 0) + (int) ($stats['updated'] ?? 0);
            $job->error_rows = (int) ($stats['failed'] ?? 0);
            $job->processed_rows = (int) ($stats['inserted'] ?? 0) + (int) ($stats['updated'] ?? 0) + (int) ($stats['skipped'] ?? 0) + (int) ($stats['failed'] ?? 0);
            $job->completed_at = now();
            $job->save();

            $this->logCompletionAudit($job, $actor, $stats);

            return [
                'paused' => false,
                'status' => $finalStatus,
                'processed_this_slice' => $processedThisSlice,
                'inserted' => (int) ($stats['inserted'] ?? 0),
                'updated' => (int) ($stats['updated'] ?? 0),
                'skipped' => (int) ($stats['skipped'] ?? 0),
                'failed' => (int) ($stats['failed'] ?? 0),
                'error_report_path' => $errorReportPath,
            ];
        } finally {
            $lock->release();
        }
    }

    private function executeStrictAtomic(
        ImportJob $job,
        AbstractImportAdapter $adapter,
        ImportContext $ctx,
        int &$processedThisSlice,
        ?callable $onChunkProcessed
    ): void {
        $rows = ImportStagingRow::query()
            ->where('import_job_id', $job->id)
            ->whereNotIn('validation_status', [
                StagingRowStatus::Imported->value,
                StagingRowStatus::Failed->value,
                StagingRowStatus::Skipped->value,
            ])
            ->orderBy('id')
            ->get();

        $invalidRows = $rows->filter(static fn (ImportStagingRow $r): bool => ! $r->is_skipped && in_array($r->validation_status, ['error', 'conflict'], true));
        if ($invalidRows->isNotEmpty()) {
            throw new RuntimeException("Mode Strict Atomic dibatalkan: masih terdapat {$invalidRows->count()} baris error yang belum diperbaiki atau di-skip.");
        }

        DB::transaction(function () use ($rows, $adapter, $ctx, &$processedThisSlice, $onChunkProcessed): void {
            foreach ($rows->chunk(500) as $chunk) {
                $this->executeChunkNonAtomic($chunk, $adapter, $ctx, throwOnRowFailure: true);
                $processedThisSlice += $chunk->count();
                if ($onChunkProcessed !== null) {
                    $onChunkProcessed($chunk->count());
                }
            }
        });
    }

    /**
     * @param  Collection<int, ImportStagingRow>  $rows
     */
    private function executeChunkNonAtomic(
        Collection $rows,
        AbstractImportAdapter $adapter,
        ImportContext $ctx,
        bool $throwOnRowFailure = false
    ): void {
        $nowIso = now()->toIso8601String();
        $executable = collect();
        $rowById = [];

        foreach ($rows as $row) {
            /** @var ImportStagingRow $row */
            $rowById[$row->id] = $row;

            if ($row->is_skipped) {
                $row->mergeMeta([
                    'execution_status' => 'skipped',
                    'executed_at' => $nowIso,
                ]);
                $row->validation_status = StagingRowStatus::Skipped->value;
                $row->save();

                continue;
            }

            if (in_array($row->validation_status, ['error', 'conflict'], true)) {
                $errText = $this->summarizeRowErrors((array) ($row->errors ?? []));
                $row->mergeMeta([
                    'execution_status' => 'failed',
                    'execution_error' => $errText,
                    'executed_at' => $nowIso,
                ]);
                $row->validation_status = StagingRowStatus::Failed->value;
                $row->save();

                continue;
            }

            $executable->push($row);
        }

        if ($executable->isEmpty()) {
            return;
        }

        try {
            $result = DB::transaction(fn () => $adapter->persistBatch($executable, $ctx));

            foreach ($result->outcomesByStagingId as $stagingId => $outcome) {
                $status = (string) ($outcome['status'] ?? 'skipped');
                if ($throwOnRowFailure && $status === 'failed') {
                    throw new RuntimeException((string) ($outcome['error'] ?? 'Gagal menyimpan baris pada mode Strict Atomic.'));
                }

                $targetRow = $rowById[$stagingId] ?? ImportStagingRow::find($stagingId);
                if ($targetRow === null) {
                    continue;
                }

                $targetRow->mergeMeta([
                    'execution_status' => $status,
                    'existing_record_id' => $outcome['record_id'] ?? $targetRow->existing_record_id,
                    'execution_error' => $outcome['error'] ?? null,
                    'executed_at' => $nowIso,
                ]);
                $targetRow->validation_status = match ($status) {
                    'inserted', 'updated' => StagingRowStatus::Imported->value,
                    'failed' => StagingRowStatus::Failed->value,
                    default => StagingRowStatus::Skipped->value,
                };
                $targetRow->save();
            }
        } catch (Throwable $batchEx) {
            if ($throwOnRowFailure) {
                throw $batchEx;
            }

            // Fallback: isolate row-by-row so 1 bad row never cancels valid peers
            foreach ($executable as $singleRow) {
                try {
                    $singleRes = DB::transaction(fn () => $adapter->persistBatch(collect([$singleRow]), $ctx));
                    $outcome = $singleRes->outcomesByStagingId[$singleRow->id] ?? ['status' => 'skipped'];
                    $status = (string) ($outcome['status'] ?? 'skipped');

                    $singleRow->mergeMeta([
                        'execution_status' => $status,
                        'existing_record_id' => $outcome['record_id'] ?? $singleRow->existing_record_id,
                        'execution_error' => $outcome['error'] ?? null,
                        'executed_at' => $nowIso,
                    ]);
                    $singleRow->validation_status = match ($status) {
                        'inserted', 'updated' => StagingRowStatus::Imported->value,
                        'failed' => StagingRowStatus::Failed->value,
                        default => StagingRowStatus::Skipped->value,
                    };
                    $singleRow->save();
                } catch (Throwable $rowEx) {
                    $singleRow->mergeMeta([
                        'execution_status' => 'failed',
                        'execution_error' => $rowEx->getMessage(),
                        'executed_at' => $nowIso,
                    ]);
                    $singleRow->validation_status = StagingRowStatus::Failed->value;
                    $singleRow->save();
                }
            }
        }
    }

    /**
     * Cross-DB portable scrubbing of transient encrypted passwords/secrets from staging rows.
     * Works identically on PostgreSQL, MySQL/MariaDB, and SQLite.
     */
    private function scrubSecretsFromStaging(ImportJob $job): void
    {
        ImportStagingRow::query()
            ->where('import_job_id', $job->id)
            ->orderBy('id')
            ->chunkById(500, function (Collection $rows): void {
                foreach ($rows as $row) {
                    /** @var ImportStagingRow $row */
                    $data = (array) ($row->normalized_data ?? []);
                    $changed = false;

                    foreach (array_keys($data) as $key) {
                        if (is_string($key) && str_starts_with($key, '__encrypted_')) {
                            unset($data[$key]);
                            $changed = true;
                        }
                    }

                    if ($changed) {
                        $row->normalized_data = $data;
                        $row->save();
                    }
                }
            });
    }

    /**
     * @param  array<string, mixed>  $errors
     */
    private function summarizeRowErrors(array $errors): string
    {
        $messages = [];
        foreach ($errors as $fieldErrors) {
            if (! is_array($fieldErrors)) {
                continue;
            }
            foreach ($fieldErrors as $e) {
                if (is_array($e) && ! empty($e['message']) && ($e['severity'] ?? 'error') === 'error') {
                    $messages[] = (string) $e['message'];
                }
            }
        }

        return $messages !== [] ? implode(' | ', array_slice($messages, 0, 3)) : 'Baris tidak lulus validasi.';
    }

    /**
     * @param  array<string, int>  $stats
     */
    private function logCompletionAudit(ImportJob $job, User $actor, array $stats): void
    {
        try {
            UnifiedAuditLogger::record(
                stream: SystemAuditLog::STREAM_DATA_DIFF,
                action: 'import.'.strtolower($job->adapter_key).'.completed',
                subject: $job,
                newValues: [
                    'adapter_key' => $job->adapter_key,
                    'job_uuid' => $job->job_uuid,
                    'inserted' => $stats['inserted'] ?? 0,
                    'updated' => $stats['updated'] ?? 0,
                    'skipped' => $stats['skipped'] ?? 0,
                    'failed' => $stats['failed'] ?? 0,
                ],
                module: 'import_export',
                actor: $actor,
            );
        } catch (Throwable) {
            // Non-blocking audit log
        }
    }
}
