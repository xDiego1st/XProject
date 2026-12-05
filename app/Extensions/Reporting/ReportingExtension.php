<?php

declare(strict_types=1);

namespace App\Extensions\Reporting;

use App\Extensions\Reporting\Models\SavedReport;
use App\Extensions\Reporting\Services\ReportBuilderService;
use App\Extensions\Reporting\Sources\AuditSummaryReportSource;
use App\Extensions\Reporting\Sources\FormSubmissionsReportSource;
use App\Extensions\Reporting\Sources\UsersReportSource;
use App\Models\User;
use App\Platform\Contracts\PlatformExtensionContract;
use App\Platform\Contracts\RegisteredFileManifestRegistry;
use App\Platform\Contracts\ReportSourceRegistry;
use App\Platform\Iam\FeatureFlagService;
use App\Policies\ReportPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

class ReportingExtension implements PlatformExtensionContract
{
    public function key(): string
    {
        return 'reporting';
    }

    public function isEnabled(?User $user = null): bool
    {
        if (! (bool) config('platform.extensions.reporting.enabled', true)) {
            return false;
        }

        $resolvedUser = $user ?? auth()->user();

        return app(FeatureFlagService::class)->isEnabled(
            'module.reporting',
            $resolvedUser instanceof User ? $resolvedUser : null
        );
    }

    /**
     * @return array<int, string|array<string, mixed>>
     */
    public function permissions(): array
    {
        return [
            [
                'name' => 'reports.view',
                'display_name' => 'Lihat Daftar Laporan Tersimpan',
                'module' => 'reporting',
                'action' => 'view',
            ],
            [
                'name' => 'reports.manage',
                'display_name' => 'Buat & Kelola Definisi Laporan',
                'module' => 'reporting',
                'action' => 'manage',
            ],
            [
                'name' => 'reports.export',
                'display_name' => 'Eksekusi & Unduh Ekspor Laporan (XLSX/CSV)',
                'module' => 'reporting',
                'action' => 'export',
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function sidebarItems(): array
    {
        if (! Route::has('admin.system.reports.index')) {
            return [];
        }

        return [
            [
                'menu_key' => 'reports',
                'label' => 'Report Builder',
                'icon' => 'ni ni-bar-chart-fill',
                'route' => 'admin.system.reports.index',
                'routes' => ['admin.system.reports.index'],
                'roles' => ['SUPER-ADMIN', 'ADMIN', 'MANAGER'],
                'permissions' => ['reports.view', 'reports.manage', 'reports.export'],
                'feature' => 'module.reporting',
                'feature_flag' => 'module.reporting',
                'extension' => $this->key(),
            ],
        ];
    }

    public function registerFileManifests(RegisteredFileManifestRegistry $registry): void
    {
        $registry->register('ext.reporting.exports', static function (): array {
            if (! Schema::hasTable('saved_reports')) {
                return [];
            }

            return SavedReport::withTrashed()
                ->whereNotNull('last_output_path')
                ->where('last_output_path', '!=', '')
                ->pluck('last_output_path')
                ->all();
        });
    }

    public function boot(): void
    {
        if (! app()->bound(ReportBuilderService::class)) {
            app()->singleton(ReportBuilderService::class);
        }

        if (app()->bound(ReportSourceRegistry::class)) {
            $registry = app(ReportSourceRegistry::class);
            $registry->register(UsersReportSource::class);
            $registry->register(AuditSummaryReportSource::class);
            $registry->register(FormSubmissionsReportSource::class);
        }

        Gate::policy(SavedReport::class, ReportPolicy::class);
    }
}
