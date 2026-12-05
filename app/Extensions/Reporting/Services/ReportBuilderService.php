<?php

declare(strict_types=1);

namespace App\Extensions\Reporting\Services;

use App\Extensions\ImportExport\Export\FormulaInjectionSanitizer;
use App\Extensions\ImportExport\Export\StreamingXlsxWriter;
use App\Extensions\Reporting\Models\SavedReport;
use App\Models\User;
use App\Platform\Audit\SystemAuditLog;
use App\Platform\Audit\UnifiedAuditLogger;
use App\Platform\Contracts\ReportSourceContract;
use App\Platform\Contracts\ReportSourceRegistry;
use App\Platform\Iam\FeatureFlagService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

class ReportBuilderService
{
    public function __construct(
        protected ReportSourceRegistry $registry,
    ) {}

    public function isEnabled(?User $user = null): bool
    {
        if (! (bool) config('platform.extensions.reporting.enabled', true)) {
            return false;
        }

        return app(FeatureFlagService::class)->isEnabled('module.reporting', $user);
    }

    /**
     * Execute a SavedReport, writing an injection-safe XLSX or CSV file to private storage.
     *
     * @throws AuthorizationException
     */
    public function execute(SavedReport $report, User $actor): SavedReport
    {
        if (! $this->isEnabled($actor)) {
            throw new AuthorizationException('Ekstensi Report Builder sedang dinonaktifkan.');
        }

        $source = $this->registry->get($report->source_key);
        if (! $source instanceof ReportSourceContract) {
            throw new InvalidArgumentException("Sumber laporan [{$report->source_key}] tidak terdaftar.");
        }

        if (! $source->canAccess($actor)) {
            throw new AuthorizationException("Anda tidak memiliki izin [{$source->requiredPermission()}] untuk mengekspor sumber laporan ini.");
        }

        $availableCols = $source->columns();
        $selectedKeys = array_values(array_intersect(
            array_map('strval', (array) $report->selected_columns),
            array_keys($availableCols)
        ));
        if ($selectedKeys === []) {
            $selectedKeys = array_keys($availableCols);
        }

        $headers = array_map(static fn (string $k): string => $availableCols[$k], $selectedKeys);
        $sanitizer = new FormulaInjectionSanitizer;
        $format = in_array($report->format, ['xlsx', 'csv'], true) ? $report->format : 'xlsx';
        $uuid = (string) Str::uuid();
        $relativePath = sprintf('reports/exports/%s/%s.%s', now()->format('Y-m'), $uuid, $format);
        $diskName = (string) config('platform.storage.private_disk', 'private');
        $disk = Storage::disk($diskName);

        $tmpPath = sys_get_temp_dir().DIRECTORY_SEPARATOR."report_{$uuid}.{$format}";
        $rowCount = 0;

        try {
            if ($format === 'csv') {
                $fh = fopen($tmpPath, 'wb');
                if ($fh === false) {
                    throw new \RuntimeException('Gagal membuat file CSV sementara.');
                }
                fwrite($fh, "\xEF\xBB\xBF");
                fputcsv($fh, $headers, ',', '"', '');
                foreach ($source->rows($actor, (array) ($report->filters ?? [])) as $row) {
                    $line = [];
                    foreach ($selectedKeys as $colKey) {
                        $line[] = $sanitizer->escapeForSpreadsheetExport($row[$colKey] ?? '');
                    }
                    fputcsv($fh, $line, ',', '"', '');
                    $rowCount++;
                }
                fclose($fh);
            } else {
                $writer = new StreamingXlsxWriter($tmpPath, $report->name, $sanitizer);
                $writer->openSheet(
                    headers: $headers,
                    title: $report->name,
                    subtitle: $source->label(),
                    exportTimeText: now()->format('Y-m-d H:i:s'),
                );
                foreach ($source->rows($actor, (array) ($report->filters ?? [])) as $row) {
                    $values = [];
                    foreach ($selectedKeys as $colKey) {
                        $values[] = $row[$colKey] ?? '';
                    }
                    $writer->writeRow($values);
                    $rowCount++;
                }
                $writer->finish();
            }

            $disk->put($relativePath, (string) file_get_contents($tmpPath));
        } finally {
            @unlink($tmpPath);
        }

        $report->update([
            'last_run_at' => now(),
            'last_row_count' => $rowCount,
            'last_output_path' => $relativePath,
        ]);

        UnifiedAuditLogger::record(
            stream: SystemAuditLog::STREAM_SYSTEM,
            action: 'report.exported',
            subject: $report,
            newValues: [
                'source_key' => $report->source_key,
                'format' => $format,
                'row_count' => $rowCount,
            ],
            module: 'reporting',
        );

        return $report->fresh();
    }
}
