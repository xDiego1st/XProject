<?php

declare(strict_types=1);

namespace App\Extensions\ImportExport;

use App\Extensions\ImportExport\Adapters\UserImportAdapter;
use App\Extensions\ImportExport\Export\FormulaInjectionSanitizer;
use App\Extensions\ImportExport\Models\ImportFile;
use App\Extensions\ImportExport\Models\ImportJob;
use App\Extensions\ImportExport\Services\DataProfilingService;
use App\Extensions\ImportExport\Services\HeaderDetectionEngine;
use App\Extensions\ImportExport\Services\ImportAdapterRegistry;
use App\Extensions\ImportExport\Services\ImportExecutionService;
use App\Extensions\ImportExport\Services\ImportFileService;
use App\Extensions\ImportExport\Services\ImportReportExportService;
use App\Extensions\ImportExport\Services\IntelligentMappingEngine;
use App\Extensions\ImportExport\Services\MappingProfileService;
use App\Extensions\ImportExport\Services\NormalizationAndTransformPipeline;
use App\Extensions\ImportExport\Services\StreamingSpreadsheetReader;
use App\Extensions\ImportExport\Services\ValidationAndDeduplicationEngine;
use App\Platform\Contracts\PlatformExtensionContract;
use App\Platform\Contracts\RegisteredFileManifestRegistry;
use App\Platform\Iam\FeatureFlagService;
use App\Policies\ImportJobPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;

class ImportExportExtension implements PlatformExtensionContract
{
    public function key(): string
    {
        return 'import_export';
    }

    public function isEnabled(): bool
    {
        if (! (bool) config('platform.extensions.import_export.enabled', true)) {
            return false;
        }

        return app(FeatureFlagService::class)->isEnabled('module.import_export');
    }

    /**
     * @return array<int, string|array<string, mixed>>
     */
    public function permissions(): array
    {
        return [
            [
                'name' => 'import_export.view',
                'display_name' => 'Lihat Riwayat Impor & Ekspor',
                'module' => 'import_export',
                'action' => 'view',
            ],
            [
                'name' => 'import_export.manage',
                'display_name' => 'Kelola Profil Pemetaan & Sesi Impor',
                'module' => 'import_export',
                'action' => 'manage',
            ],
            [
                'name' => 'import_export.execute',
                'display_name' => 'Jalankan Impor Massal',
                'module' => 'import_export',
                'action' => 'execute',
            ],
            [
                'name' => 'import_export.export',
                'display_name' => 'Ekspor Data & Laporan Error',
                'module' => 'import_export',
                'action' => 'export',
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function sidebarItems(): array
    {
        return [];
    }

    public function registerFileManifests(RegisteredFileManifestRegistry $registry): void
    {
        $registry->register('extensions.import_export.files', static function (): array {
            $paths = [];

            if (Schema::hasTable('import_files')) {
                $filePaths = ImportFile::query()
                    ->whereNotNull('file_path')
                    ->where('file_path', '!=', '')
                    ->pluck('file_path')
                    ->all();

                foreach ($filePaths as $path) {
                    $paths[] = (string) $path;
                }
            }

            if (Schema::hasTable('import_jobs')) {
                $jobs = ImportJob::query()
                    ->whereNotNull('lookup_overrides')
                    ->get(['id', 'lookup_overrides']);

                foreach ($jobs as $job) {
                    $reportPath = $job->error_report_path;
                    if (is_string($reportPath) && $reportPath !== '') {
                        $paths[] = $reportPath;
                    }
                }
            }

            return $paths;
        });
    }

    public function boot(): void
    {
        $app = app();

        if (! $app->bound(FormulaInjectionSanitizer::class)) {
            $app->singleton(FormulaInjectionSanitizer::class);
        }
        if (! $app->bound(HeaderDetectionEngine::class)) {
            $app->singleton(HeaderDetectionEngine::class);
        }
        if (! $app->bound(DataProfilingService::class)) {
            $app->singleton(DataProfilingService::class);
        }
        if (! $app->bound(IntelligentMappingEngine::class)) {
            $app->singleton(IntelligentMappingEngine::class);
        }
        if (! $app->bound(MappingProfileService::class)) {
            $app->singleton(MappingProfileService::class);
        }
        if (! $app->bound(NormalizationAndTransformPipeline::class)) {
            $app->singleton(NormalizationAndTransformPipeline::class);
        }
        if (! $app->bound(StreamingSpreadsheetReader::class)) {
            $app->singleton(StreamingSpreadsheetReader::class);
        }
        if (! $app->bound(ImportAdapterRegistry::class)) {
            $app->singleton(ImportAdapterRegistry::class, static function (): ImportAdapterRegistry {
                return new ImportAdapterRegistry([
                    'users' => UserImportAdapter::class,
                ]);
            });
        } else {
            $registry = $app->make(ImportAdapterRegistry::class);
            if (! $registry->has('users')) {
                $registry->register('users', UserImportAdapter::class);
            }
        }

        if (! $app->bound(ImportFileService::class)) {
            $app->singleton(ImportFileService::class);
        }
        if (! $app->bound(ValidationAndDeduplicationEngine::class)) {
            $app->singleton(ValidationAndDeduplicationEngine::class);
        }
        if (! $app->bound(ImportReportExportService::class)) {
            $app->singleton(ImportReportExportService::class);
        }
        if (! $app->bound(ImportExecutionService::class)) {
            $app->singleton(ImportExecutionService::class);
        }

        Gate::policy(ImportJob::class, ImportJobPolicy::class);
    }
}
