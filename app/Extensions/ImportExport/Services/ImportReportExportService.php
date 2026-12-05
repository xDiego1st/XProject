<?php

declare(strict_types=1);

namespace App\Extensions\ImportExport\Services;

use App\Extensions\ImportExport\Enums\ImportJobStatus;
use App\Extensions\ImportExport\Enums\StagingRowStatus;
use App\Extensions\ImportExport\Export\FormulaInjectionSanitizer;
use App\Extensions\ImportExport\Export\StreamingXlsxWriter;
use App\Extensions\ImportExport\Models\ImportJob;
use App\Extensions\ImportExport\Models\ImportStagingRow;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ImportReportExportService
{
    public function __construct(
        private readonly ImportAdapterRegistry $adapterRegistry,
        private readonly FormulaInjectionSanitizer $sanitizer,
        private readonly ValidationAndDeduplicationEngine $validationEngine,
    ) {}

    /**
     * Generates a streaming .xlsx Error Report strictly on the private disk.
     * FormulaInjectionSanitizer is enforced on every cell via StreamingXlsxWriter.
     */
    public function generateErrorReport(ImportJob $job): string
    {
        $adapter = $this->adapterRegistry->resolve($job->adapter_key);
        $schema = $adapter->fieldSchema();

        $mappedFields = $job->mappings()
            ->whereNotNull('target_field')
            ->where('target_field', '!=', '')
            ->pluck('target_field')
            ->unique()
            ->values()
            ->all();

        if ($mappedFields === []) {
            $mappedFields = array_values(array_filter(
                $schema->keys(),
                static fn (string $k): bool => $schema->get($k)?->sensitivity !== 'secret'
            ));
        }

        $exportFieldKeys = array_values(array_filter(
            $mappedFields,
            static fn (string $k): bool => ($schema->get($k)?->sensitivity ?? 'internal') !== 'secret'
        ));

        $headers = ['Baris Asal', 'Sheet', 'Status'];
        $widths = [12.0, 18.0, 14.0];
        $alignments = ['center', 'left', 'center'];

        foreach ($exportFieldKeys as $fk) {
            $headers[] = $schema->get($fk)?->label ?? $fk;
            $widths[] = 22.0;
            $alignments[] = 'left';
        }
        $headers[] = 'Kolom Bermasalah';
        $widths[] = 24.0;
        $alignments[] = 'left';
        $headers[] = 'Pesan Kesalahan';
        $widths[] = 38.0;
        $alignments[] = 'left';
        $headers[] = 'Saran Perbaikan';
        $widths[] = 34.0;
        $alignments[] = 'left';

        $relativePath = "imports/{$job->adapter_key}/{$job->job_uuid}/error_report_{$job->job_uuid}.xlsx";
        $target = StreamingXlsxWriter::forPrivateDisk(
            relativePath: $relativePath,
            sheetTitle: 'Laporan Error Import',
            disk: 'private',
            sanitizer: $this->sanitizer
        );

        /** @var StreamingXlsxWriter $writer */
        $writer = $target['writer'];
        $writer->openSheet(
            headers: $headers,
            widths: $widths,
            alignments: $alignments,
            referenceLabel: "Error Report ({$job->job_uuid})",
            title: 'Laporan Baris Error - '.$adapter->entityLabel(),
            subtitle: 'Daftar baris gagal validasi atau gagal eksekusi',
            exportTimeText: now()->format('d/m/Y H:i:s'),
        );

        ImportStagingRow::query()
            ->where('import_job_id', $job->id)
            ->whereIn('validation_status', [
                StagingRowStatus::Error->value,
                StagingRowStatus::Conflict->value,
                StagingRowStatus::Failed->value,
            ])
            ->orderBy('row_number')
            ->chunkById(500, function (Collection $rows) use ($writer, $exportFieldKeys, $schema): void {
                foreach ($rows as $row) {
                    /** @var ImportStagingRow $row */
                    $raw = (array) ($row->raw_data ?? []);
                    $norm = $row->getNormalizedFields();
                    $errs = (array) ($row->errors ?? []);

                    $problemCols = [];
                    $messages = [];
                    $suggestions = [];

                    foreach ($errs as $fk => $errList) {
                        if (! is_array($errList)) {
                            continue;
                        }
                        foreach ($errList as $e) {
                            if (! is_array($e)) {
                                continue;
                            }
                            $problemCols[] = $schema->get((string) $fk)?->label ?? (string) $fk;
                            if (! empty($e['message'])) {
                                $messages[] = (string) $e['message'];
                            }
                            if (! empty($e['suggestion'])) {
                                $suggestions[] = (string) $e['suggestion'];
                            }
                        }
                    }

                    if ($row->execution_error !== null) {
                        $messages[] = $row->execution_error;
                    }

                    $values = [
                        (int) $row->row_number,
                        $row->sheet_name,
                        strtoupper($row->execution_status === 'failed' ? 'FAILED' : (string) $row->validation_status),
                    ];

                    foreach ($exportFieldKeys as $fk) {
                        $values[] = $raw[$fk] ?? ($norm[$fk] ?? '');
                    }

                    $values[] = implode(', ', array_unique($problemCols));
                    $values[] = implode(' | ', array_unique($messages));
                    $values[] = implode(' | ', array_unique($suggestions));

                    $writer->writeRow($values);
                }
            });

        $writer->finish();

        return $target['relative_path'];
    }

    /**
     * Generates a template .xlsx dynamically from the Adapter's FieldSchemaRegistry on private disk.
     */
    public function generateDynamicTemplate(string $adapterKey): string
    {
        $adapter = $this->adapterRegistry->resolve($adapterKey);
        $schema = $adapter->fieldSchema();

        $headers = [];
        $sampleRow = [];
        $widths = [];
        $alignments = [];

        foreach ($schema->all() as $field) {
            if ($field->sensitivity === 'secret') {
                continue;
            }
            $headers[] = $field->label.($field->required ? ' *' : '');
            $sampleRow[] = $field->sampleHint !== '' ? $field->sampleHint : '-';
            $widths[] = 24.0;
            $alignments[] = 'left';
        }

        $relativePath = "imports/templates/template_{$adapterKey}_".now()->format('Ymd_His').'_'.Str::random(6).'.xlsx';
        $target = StreamingXlsxWriter::forPrivateDisk(
            relativePath: $relativePath,
            sheetTitle: 'Contoh Format',
            disk: 'private',
            sanitizer: $this->sanitizer
        );

        /** @var StreamingXlsxWriter $writer */
        $writer = $target['writer'];
        $writer->openSheet(
            headers: $headers,
            widths: $widths,
            alignments: $alignments,
            referenceLabel: "Template {$adapterKey}",
            title: 'Contoh Format Impor - '.$adapter->entityLabel(),
            subtitle: 'Sesuaikan kolom atau gunakan header bebas dengan pemetaan otomatis',
            exportTimeText: now()->format('d/m/Y H:i:s'),
        );
        $writer->writeRow($sampleRow);

        return $writer->finish();
    }

    /**
     * Creates a child ImportJob containing ONLY failed/error rows from $parentJob.
     */
    public function createReprocessJobFromFailedRows(ImportJob $parentJob, User $actor): ImportJob
    {
        $adapter = $this->adapterRegistry->resolve($parentJob->adapter_key);

        return DB::transaction(function () use ($parentJob, $actor, $adapter): ImportJob {
            $childJob = ImportJob::create([
                'job_uuid' => (string) Str::uuid(),
                'adapter_key' => $parentJob->adapter_key,
                'profile_id' => $parentJob->profile_id,
                'status' => ImportJobStatus::Ready->value,
                'lookup_overrides' => [
                    '_meta' => [
                        'parent_job_id' => $parentJob->id,
                        'schema_fingerprint' => $adapter->fieldSchema()->fingerprint(),
                        'scope_key' => $adapter->resolveScopeKey($actor),
                        'strategy' => $parentJob->strategy,
                        'strict_atomic' => false,
                        'is_dry_run' => false,
                        'options' => $parentJob->options,
                        'mappings_snapshot' => $parentJob->getMeta('mappings_snapshot', []),
                    ],
                    ...$parentJob->getEffectiveLookupOverrides(),
                ],
                'created_by' => $actor->id,
            ]);

            $fileIdMap = [];
            foreach ($parentJob->files as $pf) {
                $clonedFile = $childJob->files()->create([
                    'disk' => $pf->disk,
                    'file_path' => $pf->file_path,
                    'original_name' => $pf->original_name,
                    'sheet_name' => $pf->sheet_name,
                    'header_row' => $pf->header_row,
                    'detected_headers' => $pf->detected_headers,
                    'row_count' => $pf->row_count,
                ]);
                $fileIdMap[$pf->id] = $clonedFile->id;
            }

            foreach ($parentJob->mappings as $pm) {
                $childJob->mappings()->create([
                    'source_column' => $pm->source_column,
                    'target_field' => $pm->target_field,
                    'transform_rules' => $pm->transform_rules,
                ]);
            }

            $failedRows = ImportStagingRow::query()
                ->where('import_job_id', $parentJob->id)
                ->whereIn('validation_status', [
                    StagingRowStatus::Error->value,
                    StagingRowStatus::Conflict->value,
                    StagingRowStatus::Failed->value,
                ])
                ->orderBy('row_number')
                ->get();

            $now = now();
            $newIdx = 0;
            $batch = [];
            foreach ($failedRows as $fr) {
                $norm = (array) ($fr->normalized_data ?? []);
                $meta = (array) ($norm['_meta'] ?? []);
                $meta['row_index'] = $newIdx++;
                $meta['is_skipped'] = false;
                $meta['execution_status'] = 'pending';
                $meta['execution_error'] = null;
                $meta['executed_at'] = null;
                $norm['_meta'] = $meta;

                $batch[] = [
                    'import_job_id' => $childJob->id,
                    'import_file_id' => $fileIdMap[$fr->import_file_id] ?? (array_values($fileIdMap)[0] ?? $fr->import_file_id),
                    'row_number' => $fr->row_number,
                    'raw_data' => json_encode($fr->raw_data ?? [], JSON_UNESCAPED_UNICODE),
                    'normalized_data' => json_encode($norm, JSON_UNESCAPED_UNICODE),
                    'validation_status' => StagingRowStatus::Error->value,
                    'has_lookup_issue' => (bool) $fr->has_lookup_issue,
                    'errors' => json_encode($fr->errors ?? [], JSON_UNESCAPED_UNICODE),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if ($batch !== []) {
                foreach (array_chunk($batch, 500) as $chunk) {
                    DB::table('import_staging_rows')->insert($chunk);
                }
            }

            $stats = $this->validationEngine->recalculateJobSummary($childJob);
            $childJob->mergeMeta(['summary_stats' => $stats]);
            $childJob->status = ($stats['lookup_issues'] ?? 0) > 0
                ? ImportJobStatus::Reconciling->value
                : ImportJobStatus::Ready->value;
            $childJob->total_rows = $stats['total_rows'];
            $childJob->valid_rows = $stats['valid'];
            $childJob->error_rows = $stats['error'] + $stats['conflict'];
            $childJob->save();

            return $childJob->fresh(['files', 'mappings']);
        });
    }
}
