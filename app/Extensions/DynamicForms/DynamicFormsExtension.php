<?php

declare(strict_types=1);

namespace App\Extensions\DynamicForms;

use App\Extensions\DynamicForms\FieldTypes\CoreFieldCatalog;
use App\Extensions\DynamicForms\Models\FormSubmission;
use App\Extensions\DynamicForms\Search\FormSearchProvider;
use App\Extensions\DynamicForms\Services\ConditionalLogicEvaluator;
use App\Extensions\DynamicForms\Services\FormReportingService;
use App\Extensions\DynamicForms\Services\FormSchemaService;
use App\Extensions\DynamicForms\Services\FormSubmissionService;
use App\Extensions\DynamicForms\Services\FormValidationCompiler;
use App\Extensions\DynamicForms\Widgets\FormsActivityWidget;
use App\Platform\Contracts\CustomFieldTypeRegistry;
use App\Platform\Contracts\DashboardWidgetRegistry;
use App\Platform\Contracts\PlatformExtensionContract;
use App\Platform\Contracts\RegisteredFileManifestRegistry;
use App\Platform\Iam\FeatureFlagService;
use App\Platform\Search\GlobalSearchRegistry;
use App\Policies\FormSubmissionPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

class DynamicFormsExtension implements PlatformExtensionContract
{
    public function key(): string
    {
        return 'dynamic_forms';
    }

    public function isEnabled(): bool
    {
        if (! (bool) config('platform.extensions.dynamic_forms.enabled', true)) {
            return false;
        }

        return app(FeatureFlagService::class)->isEnabled('module.dynamic_forms');
    }

    /**
     * @return array<int, string|array<string, mixed>>
     */
    public function permissions(): array
    {
        return [
            [
                'name' => 'forms.view',
                'display_name' => 'Lihat Daftar Formulir Dinamis',
                'module' => 'dynamic_forms',
                'action' => 'view',
            ],
            [
                'name' => 'forms.manage',
                'display_name' => 'Kelola Struktur Formulir Dinamis',
                'module' => 'dynamic_forms',
                'action' => 'manage',
            ],
            [
                'name' => 'forms.publish',
                'display_name' => 'Terbitkan Versi Formulir Dinamis',
                'module' => 'dynamic_forms',
                'action' => 'publish',
            ],
            [
                'name' => 'forms.submissions.view',
                'display_name' => 'Lihat Pengajuan Formulir',
                'module' => 'dynamic_forms',
                'action' => 'view',
            ],
            [
                'name' => 'forms.submissions.create',
                'display_name' => 'Kirim Pengajuan Formulir',
                'module' => 'dynamic_forms',
                'action' => 'create',
            ],
            [
                'name' => 'forms.submissions.manage',
                'display_name' => 'Kelola Pengajuan Formulir',
                'module' => 'dynamic_forms',
                'action' => 'manage',
            ],
            [
                'name' => 'forms.submissions.export',
                'display_name' => 'Ekspor Data Pengajuan Formulir',
                'module' => 'dynamic_forms',
                'action' => 'export',
            ],
            [
                'name' => 'forms.reports.view',
                'display_name' => 'Lihat Statistik & Laporan Formulir',
                'module' => 'dynamic_forms',
                'action' => 'view',
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function sidebarItems(): array
    {
        if (! Route::has('admin.forms.index')) {
            return [];
        }

        return [
            [
                'label' => 'Dynamic Forms',
                'icon' => 'ni ni-file-text',
                'route' => 'admin.forms.index',
                'roles' => ['SUPER-ADMIN', 'ADMIN'],
                'permissions' => ['forms.view', 'forms.manage'],
                'feature' => 'module.dynamic_forms',
                'feature_flag' => 'module.dynamic_forms',
                'extension' => 'dynamic_forms',
            ],
        ];
    }

    public function registerFileManifests(RegisteredFileManifestRegistry $registry): void
    {
        // Form submission attachments are stored via Spatie MediaLibrary on the private disk.
    }

    public function boot(): void
    {
        $app = app();

        if (! $app->bound(ConditionalLogicEvaluator::class)) {
            $app->singleton(ConditionalLogicEvaluator::class);
        }
        if (! $app->bound(FormValidationCompiler::class)) {
            $app->singleton(FormValidationCompiler::class);
        }
        if (! $app->bound(FormSchemaService::class)) {
            $app->singleton(FormSchemaService::class);
        }
        if (! $app->bound(FormSubmissionService::class)) {
            $app->singleton(FormSubmissionService::class);
        }
        if (! $app->bound(FormReportingService::class)) {
            $app->singleton(FormReportingService::class);
        }

        $registry = $app->make(CustomFieldTypeRegistry::class);
        CoreFieldCatalog::registerAll($registry);

        if ($app->bound(DashboardWidgetRegistry::class)) {
            $app->make(DashboardWidgetRegistry::class)->register(FormsActivityWidget::class);
        }

        if ($app->bound(GlobalSearchRegistry::class)) {
            $app->make(GlobalSearchRegistry::class)->register(FormSearchProvider::class);
        }

        Gate::policy(FormSubmission::class, FormSubmissionPolicy::class);
    }
}
