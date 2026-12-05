<?php

declare(strict_types=1);

namespace App\Extensions\ImportExport\Services;

use App\Extensions\ImportExport\Adapters\AbstractImportAdapter;
use App\Extensions\ImportExport\DTO\BatchResolutionResult;
use App\Extensions\ImportExport\DTO\ImportContext;
use App\Extensions\ImportExport\Enums\FieldDataType;
use App\Extensions\ImportExport\Enums\ImportJobStatus;
use App\Extensions\ImportExport\Enums\StagingRowStatus;
use App\Extensions\ImportExport\Models\ImportFile;
use App\Extensions\ImportExport\Models\ImportJob;
use App\Extensions\ImportExport\Models\ImportStagingRow;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ValidationAndDeduplicationEngine
{
    public function __construct(
        private readonly ImportAdapterRegistry $adapterRegistry,
        private readonly StreamingSpreadsheetReader $reader,
        private readonly NormalizationAndTransformPipeline $normalizer,
    ) {}

    /**
     * Streams all selected sheets from all files of $job into import_staging_rows.
     *
     * @param  array<string, array<string, mixed>>  $mappingsByCol
     * @return array<string, int>
     */
    public function buildStagingForJob(
        ImportJob $job,
        User $actor,
        array $mappingsByCol,
        ?callable $onProgress = null
    ): array {
        $adapter = $this->adapterRegistry->resolve($job->adapter_key);
        $schema = $adapter->fieldSchema();

        $job->mergeMeta([
            'schema_fingerprint' => $schema->fingerprint(),
            'mappings_snapshot' => $mappingsByCol,
        ]);
        $job->status = ImportJobStatus::Validating->value;
        $job->save();

        // Persist mapped columns in import_mappings (unique per job + target_field)
        DB::transaction(function () use ($job, $mappingsByCol): void {
            $job->mappings()->delete();
            $rowsToInsert = [];
            $now = now();
            $seenTargets = [];

            foreach ($mappingsByCol as $colLetter => $m) {
                $action = (string) ($m['action'] ?? 'SKIP');
                $targetField = isset($m['target_field_key']) ? trim((string) $m['target_field_key']) : '';

                if ($action !== 'MAP' || $targetField === '' || isset($seenTargets[$targetField])) {
                    continue;
                }

                $seenTargets[$targetField] = true;
                $rowsToInsert[] = [
                    'import_job_id' => $job->id,
                    'source_column' => (string) ($m['source_header'] ?? $colLetter),
                    'target_field' => $targetField,
                    'transform_rules' => json_encode([
                        'column_index' => (int) ($m['column_index'] ?? 1),
                        'column_letter' => (string) $colLetter,
                        'normalized_header' => (string) ($m['normalized_header'] ?? ''),
                        'inferred_data_type' => (string) ($m['inferred_data_type'] ?? 'text'),
                        'confidence_score' => (int) ($m['confidence_score'] ?? 0),
                        'confidence_tier' => (string) ($m['confidence_tier'] ?? 'unmapped'),
                        'match_reason' => $m['match_reason'] ?? null,
                        'is_manual_override' => (bool) ($m['is_manual_override'] ?? false),
                        'transform_options' => $m['transform_options'] ?? [],
                    ], JSON_UNESCAPED_UNICODE),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if ($rowsToInsert !== []) {
                DB::table('import_mappings')->insert($rowsToInsert);
            }

            ImportStagingRow::where('import_job_id', $job->id)->delete();
        });

        $activeColMap = [];
        $mappedFieldKeys = [];
        foreach ($mappingsByCol as $colLetter => $m) {
            if (($m['action'] ?? 'SKIP') === 'MAP' && ! empty($m['target_field_key']) && $schema->has((string) $m['target_field_key'])) {
                $targetKey = (string) $m['target_field_key'];
                $activeColMap[(string) $colLetter] = $targetKey;
                $mappedFieldKeys[] = $targetKey;
            }
        }
        $mappedFieldKeys = array_values(array_unique($mappedFieldKeys));

        $job->load('files');
        $fileHashes = $job->files->map(static fn (ImportFile $f): string => $f->file_sha256)->sort()->values()->all();
        $mappingHash = hash('sha256', (string) json_encode($activeColMap));
        $idempotencyKey = hash('sha256', implode('|', [
            $actor->id,
            $job->adapter_key,
            $job->scope_key,
            implode(',', $fileHashes),
            $mappingHash,
        ]));

        $ctx = new ImportContext(
            job: $job,
            actor: $actor,
            scopeKey: $job->scope_key,
            strategy: $job->strategyEnum(),
            isDryRun: false,
            lookupOverrides: $job->getEffectiveLookupOverrides(),
            options: $job->options,
            mappedFieldKeys: $mappedFieldKeys,
        );

        $chunkSize = 500;
        $skipHiddenRows = (bool) ($ctx->options['ignore_hidden_rows'] ?? true);

        $rowIndex = 0;
        $seenDedupHashes = [];

        foreach ($job->files as $importFile) {
            /** @var ImportFile $importFile */
            $absPath = $importFile->absolutePath();
            if (! is_file($absPath)) {
                continue;
            }

            $selectedSheets = collect($importFile->sheets_metadata)
                ->filter(static fn (array $s): bool => ! empty($s['selected']))
                ->values();

            if ($selectedSheets->isEmpty()) {
                $selectedSheets = collect([['name' => $importFile->sheet_name ?: 'Sheet1']]);
            }

            $startDataRow = max(2, ((int) $importFile->header_row) + 1);

            foreach ($selectedSheets as $sheetMeta) {
                $sheetName = (string) ($sheetMeta['name'] ?? 'Sheet1');

                $this->reader->streamDataRows(
                    absolutePath: $absPath,
                    extension: $importFile->extension,
                    sheetName: $sheetName,
                    startDataRow: $startDataRow,
                    chunkSize: $chunkSize,
                    skipHiddenRows: $skipHiddenRows,
                    onChunk: function (array $chunkRows) use (
                        $job,
                        $importFile,
                        $sheetName,
                        $activeColMap,
                        $adapter,
                        $ctx,
                        &$rowIndex,
                        &$seenDedupHashes,
                        $onProgress
                    ): void {
                        $this->processAndInsertChunk(
                            job: $job,
                            importFile: $importFile,
                            sheetName: $sheetName,
                            chunkRows: $chunkRows,
                            activeColMap: $activeColMap,
                            adapter: $adapter,
                            ctx: $ctx,
                            rowIndex: $rowIndex,
                            seenDedupHashes: $seenDedupHashes
                        );

                        if ($onProgress !== null) {
                            $onProgress($rowIndex);
                        }
                    }
                );
            }
        }

        $stats = $this->recalculateJobSummary($job);
        $nextStatus = ($stats['lookup_issues'] ?? 0) > 0
            ? ImportJobStatus::Reconciling->value
            : ImportJobStatus::Ready->value;

        $job->mergeMeta([
            'idempotency_key' => $idempotencyKey,
            'summary_stats' => $stats,
        ]);
        $job->status = $nextStatus;
        $job->total_rows = $stats['total_rows'];
        $job->valid_rows = $stats['valid'];
        $job->error_rows = $stats['error'] + $stats['conflict'];
        $job->save();

        return $stats;
    }

    /**
     * Applies a bulk lookup reconciliation override to matching staged rows.
     */
    public function applyBulkLookupOverride(
        ImportJob $job,
        string $pairKey,
        mixed $resolvedValue,
        User $actor
    ): int {
        $job->setLookupOverride($pairKey, [
            'resolved_value' => $resolvedValue,
            'actor_id' => $actor->id,
            'at' => now()->toIso8601String(),
        ]);
        $job->save();

        $affected = 0;
        $adapter = $this->adapterRegistry->resolve($job->adapter_key);
        $ctx = $this->buildContextForJob($job->fresh(), $actor);

        $query = ImportStagingRow::query()
            ->where('import_job_id', $job->id)
            ->where('has_lookup_issue', true)
            ->orderBy('id');

        $query->chunkById(500, function (Collection $rows) use ($adapter, $ctx, $pairKey, &$affected): void {
            $matching = $rows->filter(static fn (ImportStagingRow $r): bool => $r->lookup_pair_key === $pairKey);
            if ($matching->isNotEmpty()) {
                $this->revalidateExistingStagingChunk($matching, $adapter, $ctx);
                $affected += $matching->count();
            }
        });

        $stats = $this->recalculateJobSummary($job);
        $job->mergeMeta(['summary_stats' => $stats]);
        $job->status = ($stats['lookup_issues'] ?? 0) > 0
            ? ImportJobStatus::Reconciling->value
            : ImportJobStatus::Ready->value;
        $job->total_rows = $stats['total_rows'];
        $job->valid_rows = $stats['valid'];
        $job->error_rows = $stats['error'] + $stats['conflict'];
        $job->save();

        return $affected;
    }

    /**
     * @param  array<string, mixed>  $editedFields
     */
    public function updateSingleStagingRow(ImportStagingRow $row, array $editedFields, User $actor): ImportStagingRow
    {
        $job = $row->job;
        $adapter = $this->adapterRegistry->resolve($job->adapter_key);
        $schema = $adapter->fieldSchema();
        $editableKeys = $schema->editableKeys();

        $manualEdits = $row->manual_edits;
        $normalized = $row->getNormalizedFields();

        foreach ($editedFields as $fieldKey => $newVal) {
            if (! in_array($fieldKey, $editableKeys, true)) {
                continue;
            }
            $before = $normalized[$fieldKey] ?? ($row->raw_data[$fieldKey] ?? null);
            $manualEdits[$fieldKey] = [
                'before' => $before,
                'after' => $newVal,
                'edited_by' => $actor->id,
                'at' => now()->toIso8601String(),
            ];
        }

        $row->mergeMeta(['manual_edits' => $manualEdits]);
        $row->save();

        $ctx = $this->buildContextForJob($job, $actor);
        $this->revalidateExistingStagingChunk(collect([$row]), $adapter, $ctx);

        $stats = $this->recalculateJobSummary($job);
        $job->mergeMeta(['summary_stats' => $stats]);
        $job->total_rows = $stats['total_rows'];
        $job->valid_rows = $stats['valid'];
        $job->error_rows = $stats['error'] + $stats['conflict'];
        $job->save();

        return $row->fresh();
    }

    /**
     * @return array<string, int>
     */
    public function revalidateForStrategy(ImportJob $job, User $actor): array
    {
        $adapter = $this->adapterRegistry->resolve($job->adapter_key);
        $ctx = $this->buildContextForJob($job, $actor);

        ImportStagingRow::query()
            ->where('import_job_id', $job->id)
            ->orderBy('id')
            ->chunkById(500, function (Collection $rows) use ($adapter, $ctx): void {
                $this->revalidateExistingStagingChunk($rows, $adapter, $ctx);
            });

        $stats = $this->recalculateJobSummary($job);
        $job->mergeMeta(['summary_stats' => $stats]);
        $job->total_rows = $stats['total_rows'];
        $job->valid_rows = $stats['valid'];
        $job->error_rows = $stats['error'] + $stats['conflict'];
        $job->save();

        return $stats;
    }

    /**
     * Runs a read-only Dry-Run simulation using portable SQL SUM(CASE WHEN ...).
     *
     * @return array<string, mixed>
     */
    public function runDryRunSimulation(ImportJob $job, User $actor): array
    {
        $this->revalidateForStrategy($job, $actor);

        $stats = $this->recalculateJobSummary($job);

        $sampleDiffs = ImportStagingRow::query()
            ->where('import_job_id', $job->id)
            ->whereIn('validation_status', [StagingRowStatus::Valid->value, StagingRowStatus::Warning->value])
            ->orderBy('row_number')
            ->limit(50)
            ->get()
            ->filter(static fn (ImportStagingRow $r): bool => ! $r->is_skipped && $r->row_action === 'update')
            ->take(5)
            ->map(static function (ImportStagingRow $r): array {
                $norm = $r->getNormalizedFields();

                return [
                    'source_row_number' => $r->source_row_number,
                    'summary' => (string) ($norm['name'] ?? ('Baris #'.$r->source_row_number)),
                    'diff' => $r->diff_payload,
                ];
            })
            ->values()
            ->all();

        $willInsert = (int) ($stats['new_count'] ?? 0);
        $willUpdate = (int) ($stats['update_count'] ?? 0);
        $willSkipIdentical = (int) ($stats['identical_count'] ?? 0);
        $willSkipManual = max(0, (int) ($stats['skipped_count'] ?? 0) - $willSkipIdentical);
        $blockedErrors = (int) ($stats['error'] ?? 0) + (int) ($stats['conflict'] ?? 0);

        $job->is_dry_run = true;
        $job->save();

        return [
            'strategy' => $job->strategy,
            'strategy_label' => $job->strategyEnum()->label(),
            'total_rows' => $stats['total_rows'],
            'will_insert' => $willInsert,
            'will_update' => $willUpdate,
            'will_skip_identical' => $willSkipIdentical,
            'will_skip_manual' => $willSkipManual,
            'blocked_errors' => $blockedErrors,
            'warnings' => $stats['warning'],
            'unresolved_lookups' => $stats['lookup_issues'],
            'sample_diffs' => $sampleDiffs,
            'simulated_at' => now()->toIso8601String(),
            'stats' => array_merge($stats, [
                'will_insert' => $willInsert,
                'will_update' => $willUpdate,
                'will_skip_identical' => $willSkipIdentical,
                'will_skip_manual' => $willSkipManual,
                'blocked_errors' => $blockedErrors,
            ]),
        ];
    }

    /**
     * Portable SQL SUM(CASE WHEN ...) aggregation (compatible with PostgreSQL, MySQL, and SQLite).
     *
     * @return array<string, int>
     */
    public function recalculateJobSummary(ImportJob $job): array
    {
        $agg = DB::table('import_staging_rows')
            ->where('import_job_id', $job->id)
            ->selectRaw('
                COUNT(*) AS total_rows,
                SUM(CASE WHEN validation_status = ? THEN 1 ELSE 0 END) AS valid_count,
                SUM(CASE WHEN validation_status = ? THEN 1 ELSE 0 END) AS warning_count,
                SUM(CASE WHEN validation_status = ? THEN 1 ELSE 0 END) AS error_count,
                SUM(CASE WHEN validation_status = ? THEN 1 ELSE 0 END) AS duplicate_file_count,
                SUM(CASE WHEN validation_status = ? THEN 1 ELSE 0 END) AS duplicate_db_count,
                SUM(CASE WHEN validation_status = ? THEN 1 ELSE 0 END) AS conflict_count,
                SUM(CASE WHEN validation_status = ? THEN 1 ELSE 0 END) AS imported_count,
                SUM(CASE WHEN validation_status = ? THEN 1 ELSE 0 END) AS failed_count,
                SUM(CASE WHEN validation_status = ? THEN 1 ELSE 0 END) AS skipped_status_count,
                SUM(CASE WHEN has_lookup_issue THEN 1 ELSE 0 END) AS lookup_issues
            ', [
                StagingRowStatus::Valid->value,
                StagingRowStatus::Warning->value,
                StagingRowStatus::Error->value,
                StagingRowStatus::DuplicateFile->value,
                StagingRowStatus::DuplicateDb->value,
                StagingRowStatus::Conflict->value,
                StagingRowStatus::Imported->value,
                StagingRowStatus::Failed->value,
                StagingRowStatus::Skipped->value,
            ])
            ->first();

        $newCount = 0;
        $updateCount = 0;
        $identicalCount = 0;
        $skippedCount = 0;
        $inserted = 0;
        $updated = 0;
        $executedSkipped = 0;
        $executedFailed = 0;

        ImportStagingRow::query()
            ->where('import_job_id', $job->id)
            ->select(['id', 'validation_status', 'normalized_data'])
            ->chunkById(500, function (Collection $chunk) use (
                &$newCount,
                &$updateCount,
                &$identicalCount,
                &$skippedCount,
                &$inserted,
                &$updated,
                &$executedSkipped,
                &$executedFailed
            ): void {
                foreach ($chunk as $row) {
                    /** @var ImportStagingRow $row */
                    $isSkipped = $row->is_skipped;
                    $action = $row->row_action;
                    $valStatus = (string) $row->validation_status;
                    $execStatus = $row->execution_status;

                    if ($isSkipped) {
                        $skippedCount++;
                    }
                    if ($action === 'identical') {
                        $identicalCount++;
                    }
                    if (! $isSkipped && ! in_array($valStatus, ['error', 'conflict', 'failed'], true)) {
                        if ($action === 'insert') {
                            $newCount++;
                        } elseif ($action === 'update') {
                            $updateCount++;
                        }
                    }

                    if ($execStatus === 'inserted') {
                        $inserted++;
                    } elseif ($execStatus === 'updated') {
                        $updated++;
                    } elseif ($execStatus === 'skipped') {
                        $executedSkipped++;
                    } elseif ($execStatus === 'failed') {
                        $executedFailed++;
                    }
                }
            });

        return [
            'total_rows' => (int) ($agg->total_rows ?? 0),
            'valid' => (int) ($agg->valid_count ?? 0),
            'warning' => (int) ($agg->warning_count ?? 0),
            'error' => (int) ($agg->error_count ?? 0),
            'duplicate_file' => (int) ($agg->duplicate_file_count ?? 0),
            'duplicate_db' => (int) ($agg->duplicate_db_count ?? 0),
            'conflict' => (int) ($agg->conflict_count ?? 0),
            'new_count' => $newCount,
            'update_count' => $updateCount,
            'identical_count' => $identicalCount,
            'skipped_count' => $skippedCount,
            'lookup_issues' => (int) ($agg->lookup_issues ?? 0),
            'inserted' => $inserted,
            'updated' => $updated,
            'skipped' => $executedSkipped,
            'failed' => $executedFailed,
        ];
    }

    public function buildContextForJob(ImportJob $job, User $actor): ImportContext
    {
        $mappedFieldKeys = $job->mappings()
            ->whereNotNull('target_field')
            ->where('target_field', '!=', '')
            ->pluck('target_field')
            ->unique()
            ->values()
            ->all();

        return new ImportContext(
            job: $job,
            actor: $actor,
            scopeKey: $job->scope_key,
            strategy: $job->strategyEnum(),
            isDryRun: $job->is_dry_run,
            lookupOverrides: $job->getEffectiveLookupOverrides(),
            options: $job->options,
            mappedFieldKeys: $mappedFieldKeys,
        );
    }

    /**
     * Cross-DB portable filter on `_meta` JSON keys inside `normalized_data`.
     */
    public function applyMetaFilter(Builder $query, string $metaKey, string|bool $value): Builder
    {
        $driver = $query->getConnection()->getDriverName();

        if (is_bool($value)) {
            return match ($driver) {
                'pgsql' => $query->whereRaw("COALESCE((normalized_data->'_meta'->>'{$metaKey}')::boolean, false) = ?", [$value]),
                'mysql', 'mariadb' => $query->whereRaw("JSON_EXTRACT(normalized_data, '$._meta.{$metaKey}') = ?", [$value]),
                default => $query->whereRaw("COALESCE(json_extract(normalized_data, '$._meta.{$metaKey}'), 0) = ?", [$value ? 1 : 0]),
            };
        }

        return match ($driver) {
            'pgsql' => $query->whereRaw("normalized_data->'_meta'->>'{$metaKey}' = ?", [$value]),
            'mysql', 'mariadb' => $query->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(normalized_data, '$._meta.{$metaKey}')) = ?", [$value]),
            default => $query->whereRaw("json_extract(normalized_data, '$._meta.{$metaKey}') = ?", [$value]),
        };
    }

    /**
     * @param  array<int, array{source_row_number: int, cells: array<string, mixed>}>  $chunkRows
     * @param  array<string, string>  $activeColMap
     * @param  array<string, int>  $seenDedupHashes
     */
    private function processAndInsertChunk(
        ImportJob $job,
        ImportFile $importFile,
        string $sheetName,
        array $chunkRows,
        array $activeColMap,
        AbstractImportAdapter $adapter,
        ImportContext $ctx,
        int &$rowIndex,
        array &$seenDedupHashes
    ): void {
        $stagedItems = [];

        foreach ($chunkRows as $cRow) {
            $sourceRowNum = (int) $cRow['source_row_number'];
            $cells = (array) $cRow['cells'];

            $rawFieldValues = [];
            $hasMappedContent = false;
            foreach ($activeColMap as $colLetter => $fieldKey) {
                $val = $cells[$colLetter] ?? '';
                if (trim((string) $val) !== '') {
                    $hasMappedContent = true;
                }
                $rawFieldValues[$fieldKey] = $val;
            }

            if (! $hasMappedContent) {
                continue;
            }

            $currentIdx = $rowIndex++;
            $stagedItems[] = $this->evaluateSingleRawItem(
                rowIndex: $currentIdx,
                sourceRowNum: $sourceRowNum,
                rawFieldValues: $rawFieldValues,
                adapter: $adapter,
                ctx: $ctx
            );
        }

        if ($stagedItems === []) {
            return;
        }

        $batchRes = $adapter->resolveAndValidateBatch($stagedItems, $ctx);
        $now = now();
        $insertRows = [];

        foreach ($stagedItems as $item) {
            $idx = $item['row_index'];
            $final = $this->mergeAdapterResolutionIntoItem($item, $batchRes, $adapter, $ctx, $seenDedupHashes);

            $normalizedPayload = $final['normalized_values'];
            $normalizedPayload['_meta'] = [
                'row_index' => $idx,
                'sheet_name' => $sheetName,
                'dedup_key_hash' => $final['dedup_key_hash'],
                'existing_record_id' => $final['existing_record_id'],
                'row_action' => $final['row_action'],
                'is_skipped' => $final['is_skipped'],
                'lookup_pair_key' => $final['lookup_pair_key'],
                'resolved_relations' => $final['resolved_relations'],
                'manual_edits' => [],
                'diff_payload' => $final['diff_payload'],
                'execution_status' => 'pending',
                'execution_error' => null,
                'executed_at' => null,
            ];

            $insertRows[] = [
                'import_job_id' => $job->id,
                'import_file_id' => $importFile->id,
                'row_number' => $final['source_row_number'],
                'raw_data' => json_encode($final['raw_values'], JSON_UNESCAPED_UNICODE),
                'normalized_data' => json_encode($normalizedPayload, JSON_UNESCAPED_UNICODE),
                'validation_status' => $final['validation_status'],
                'has_lookup_issue' => $final['has_lookup_issue'],
                'errors' => json_encode($final['validation_errors'], JSON_UNESCAPED_UNICODE),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::table('import_staging_rows')->insert($insertRows);
    }

    /**
     * @param  Collection<int, ImportStagingRow>  $rows
     */
    private function revalidateExistingStagingChunk(Collection $rows, AbstractImportAdapter $adapter, ImportContext $ctx): void
    {
        if ($rows->isEmpty()) {
            return;
        }

        $stagedItems = [];
        $modelByRowIndex = [];
        $seenDedupHashes = [];

        foreach ($rows as $row) {
            /** @var ImportStagingRow $row */
            $raw = (array) ($row->raw_data ?? []);
            foreach ($row->manual_edits as $fk => $edit) {
                if (is_array($edit) && array_key_exists('after', $edit)) {
                    $raw[$fk] = $edit['after'];
                }
            }

            $rowIndex = (int) $row->getMeta('row_index', $row->id);
            $normFields = $row->getNormalizedFields();

            $item = $this->evaluateSingleRawItem(
                rowIndex: $rowIndex,
                sourceRowNum: (int) $row->row_number,
                rawFieldValues: $raw,
                adapter: $adapter,
                ctx: $ctx,
                existingEncryptedPassword: $normFields['__encrypted_password'] ?? null
            );

            $stagedItems[] = $item;
            $modelByRowIndex[$rowIndex] = $row;
        }

        $batchRes = $adapter->resolveAndValidateBatch($stagedItems, $ctx);

        foreach ($stagedItems as $item) {
            $idx = $item['row_index'];
            $model = $modelByRowIndex[$idx];
            $final = $this->mergeAdapterResolutionIntoItem($item, $batchRes, $adapter, $ctx, $seenDedupHashes);

            $normalizedPayload = $final['normalized_values'];
            $existingMeta = (array) (($model->normalized_data ?? [])['_meta'] ?? []);
            $normalizedPayload['_meta'] = array_merge($existingMeta, [
                'row_index' => $idx,
                'dedup_key_hash' => $final['dedup_key_hash'],
                'existing_record_id' => $final['existing_record_id'],
                'row_action' => $final['row_action'],
                'is_skipped' => $final['is_skipped'],
                'lookup_pair_key' => $final['lookup_pair_key'],
                'resolved_relations' => $final['resolved_relations'],
                'diff_payload' => $final['diff_payload'],
            ]);

            $model->update([
                'normalized_data' => $normalizedPayload,
                'validation_status' => $final['validation_status'],
                'has_lookup_issue' => $final['has_lookup_issue'],
                'errors' => $final['validation_errors'],
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $rawFieldValues
     * @return array<string, mixed>
     */
    private function evaluateSingleRawItem(
        int $rowIndex,
        int $sourceRowNum,
        array $rawFieldValues,
        AbstractImportAdapter $adapter,
        ImportContext $ctx,
        ?string $existingEncryptedPassword = null
    ): array {
        $schema = $adapter->fieldSchema();
        $normResult = $this->normalizer->normalizeRow($rawFieldValues, $schema);
        $normalized = $normResult['normalized'];
        $errors = $normResult['errors'];

        // Secret protection: encrypt plaintext password immediately so raw_data never retains raw secrets
        $sanitizedRaw = $rawFieldValues;
        foreach ($schema->all() as $field) {
            if ($field->sensitivity === 'secret') {
                $plainSecret = (string) ($normalized[$field->key] ?? '');
                if ($plainSecret !== '' && $plainSecret !== '[TERENKRIPSI]' && $plainSecret !== '[REDACTED]') {
                    $normalized['__encrypted_'.$field->key] = Crypt::encryptString($plainSecret);
                    $normalized[$field->key] = '[TERENKRIPSI]';
                } elseif ($existingEncryptedPassword !== null && $field->key === 'password') {
                    $normalized['__encrypted_password'] = $existingEncryptedPassword;
                    $normalized['password'] = '[TERENKRIPSI]';
                }
                if (isset($sanitizedRaw[$field->key]) && trim((string) $sanitizedRaw[$field->key]) !== '') {
                    $sanitizedRaw[$field->key] = '[REDACTED]';
                }
            }
        }

        // Optional LookupReconciliationContract resolution
        $resolvedRelations = [];
        $hasLookupIssue = false;
        $lookupPairKey = null;
        $reconciler = $adapter->lookupReconciler();

        if ($reconciler !== null) {
            foreach ($schema->all() as $field) {
                if ($field->relationResolver === null) {
                    continue;
                }

                $rawLookupVal = $normalized[$field->key] ?? null;
                $res = $reconciler->reconcile($rawLookupVal, [
                    'field' => $field->key,
                    'row' => $normalized,
                    'overrides' => $ctx->lookupOverrides,
                ]);

                $pairKey = hash('sha256', $reconciler->key().':'.$field->key.':'.strtolower(trim((string) $rawLookupVal)));
                $resolvedRelations[$field->key] = [
                    'raw' => $rawLookupVal,
                    'matched' => (bool) ($res['matched'] ?? false),
                    'resolved_value' => $res['resolved_value'] ?? null,
                    'candidates' => $res['candidates'] ?? [],
                    'pair_key' => $pairKey,
                ];

                if (! ($res['matched'] ?? false)) {
                    $hasLookupIssue = true;
                    $lookupPairKey = $pairKey;
                    $errors[$field->key][] = [
                        'severity' => 'error',
                        'code' => 'LOOKUP_UNRESOLVED',
                        'message' => "Referensi {$field->label} ('".((string) $rawLookupVal)."') belum ditemukan.",
                        'received' => (string) $rawLookupVal,
                        'expected' => 'Nilai referensi yang valid',
                        'suggestion' => 'Pilih padanan referensi pada langkah Rekonsiliasi Referensi.',
                    ];
                } else {
                    $normalized[$field->key] = $res['resolved_value'];
                }
            }
        }

        $normalized = $adapter->transformRow($normalized, $resolvedRelations, $ctx);

        $rules = [];
        $attributes = [];
        foreach ($schema->all() as $field) {
            if ($field->type === FieldDataType::Relation || $field->sensitivity === 'secret') {
                continue;
            }
            if ($field->validationRules !== []) {
                $rules[$field->key] = $field->validationRules;
                $attributes[$field->key] = $field->label;
            } elseif ($field->required) {
                $rules[$field->key] = ['required'];
                $attributes[$field->key] = $field->label;
            }
        }

        if ($rules !== []) {
            $validator = Validator::make($normalized, $rules, [], $attributes);
            if ($validator->fails()) {
                foreach ($validator->errors()->messages() as $fk => $msgs) {
                    foreach ($msgs as $msg) {
                        $errors[$fk][] = [
                            'severity' => 'error',
                            'code' => 'VALIDATION_FAILED',
                            'message' => $msg,
                            'received' => (string) ($normalized[$fk] ?? ''),
                            'expected' => $schema->get($fk)?->sampleHint ?? '',
                            'suggestion' => 'Perbaiki nilai melalui tombol Koreksi pada baris ini.',
                        ];
                    }
                }
            }
        }

        return [
            'row_index' => $rowIndex,
            'source_row_number' => $sourceRowNum,
            'raw_values' => $sanitizedRaw,
            'normalized_values' => $normalized,
            'resolved_relations' => $resolvedRelations,
            'has_lookup_issue' => $hasLookupIssue,
            'lookup_pair_key' => $lookupPairKey,
            'validation_errors' => $errors,
        ];
    }

    /**
     * @param  array<string, mixed>  $item
     * @param  array<string, int>  $seenDedupHashes
     * @return array<string, mixed>
     */
    private function mergeAdapterResolutionIntoItem(
        array $item,
        BatchResolutionResult $batchRes,
        AbstractImportAdapter $adapter,
        ImportContext $ctx,
        array &$seenDedupHashes
    ): array {
        $idx = $item['row_index'];
        $normalized = array_merge($item['normalized_values'], $batchRes->normalizedOverridesByRowIndex[$idx] ?? []);
        $errors = $item['validation_errors'];

        foreach ($batchRes->extraErrorsByRowIndex[$idx] ?? [] as $fk => $errList) {
            foreach ($errList as $err) {
                $errors[$fk][] = $err;
            }
        }
        foreach ($batchRes->extraWarningsByRowIndex[$idx] ?? [] as $fk => $warnList) {
            foreach ($warnList as $w) {
                $errors[$fk][] = $w;
            }
        }

        $dedupKey = $adapter->buildDeduplicationKey($normalized, $item['resolved_relations']);
        $dedupHash = ($dedupKey !== null && $dedupKey !== '') ? hash('sha256', strtolower($dedupKey)) : null;

        $isDuplicateFile = false;
        if ($dedupHash !== null && ! isset($batchRes->statusOverrideByRowIndex[$idx])) {
            if (isset($seenDedupHashes[$dedupHash])) {
                $isDuplicateFile = true;
                $firstRow = $seenDedupHashes[$dedupHash];
                $errors['_row'][] = [
                    'severity' => 'warning',
                    'code' => 'DUPLICATE_IN_FILE',
                    'message' => "Baris duplikat di dalam file (sama dengan baris #{$firstRow}).",
                    'received' => $dedupKey,
                    'expected' => 'Baris unik per file',
                    'suggestion' => 'Baris duplikat dilewati otomatis agar tidak terjadi penulisan ganda.',
                ];
            } else {
                $seenDedupHashes[$dedupHash] = $item['source_row_number'];
            }
        }

        $existing = $batchRes->existingByRowIndex[$idx] ?? null;
        $existingId = $existing['id'] ?? null;
        $diff = $batchRes->diffsByRowIndex[$idx] ?? [];
        $rowAction = $batchRes->rowActionsByRowIndex[$idx] ?? ($existingId !== null ? 'update' : 'insert');
        $isSkipped = (bool) ($batchRes->forceSkipByRowIndex[$idx] ?? false);

        $isConflictOverride = ($batchRes->statusOverrideByRowIndex[$idx] ?? null) === StagingRowStatus::Conflict->value;
        if (($rowAction === 'identical' || $rowAction === 'skip') && ! $isConflictOverride) {
            $isSkipped = true;
        }
        if ($isDuplicateFile) {
            $isSkipped = true;
            $rowAction = 'skip';
        }

        $hasHardError = false;
        $hasWarning = false;
        foreach ($errors as $errGroup) {
            foreach ($errGroup as $entry) {
                if (($entry['severity'] ?? 'error') === 'error') {
                    $hasHardError = true;
                } else {
                    $hasWarning = true;
                }
            }
        }

        if (isset($batchRes->statusOverrideByRowIndex[$idx])) {
            $validationStatus = $batchRes->statusOverrideByRowIndex[$idx];
        } elseif ($hasHardError) {
            $validationStatus = StagingRowStatus::Error->value;
        } elseif ($isDuplicateFile) {
            $validationStatus = StagingRowStatus::DuplicateFile->value;
        } elseif ($existingId !== null && $rowAction === 'skip' && $ctx->strategy->value === 'insert_only') {
            $validationStatus = StagingRowStatus::DuplicateDb->value;
        } elseif ($hasWarning) {
            $validationStatus = StagingRowStatus::Warning->value;
        } else {
            $validationStatus = StagingRowStatus::Valid->value;
        }

        return [
            'source_row_number' => $item['source_row_number'],
            'dedup_key_hash' => $dedupHash,
            'existing_record_id' => $existingId !== null ? (int) $existingId : null,
            'row_action' => $rowAction,
            'validation_status' => $validationStatus,
            'is_skipped' => $isSkipped,
            'has_lookup_issue' => $item['has_lookup_issue'],
            'lookup_pair_key' => $item['lookup_pair_key'],
            'raw_values' => $item['raw_values'],
            'normalized_values' => $normalized,
            'resolved_relations' => $item['resolved_relations'],
            'validation_errors' => $errors,
            'diff_payload' => $diff,
        ];
    }
}
