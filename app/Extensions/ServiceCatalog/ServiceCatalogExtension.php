<?php

declare(strict_types=1);

namespace App\Extensions\ServiceCatalog;

use App\Models\ServiceCatalog;
use App\Models\User;
use App\Platform\Contracts\PlatformExtensionContract;
use App\Platform\Contracts\RegisteredFileManifestRegistry;
use App\Platform\Iam\FeatureFlagService;
use App\Policies\ServiceCatalogPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

class ServiceCatalogExtension implements PlatformExtensionContract
{
    public function key(): string
    {
        return 'service_catalog';
    }

    public function name(): string
    {
        return 'Service Catalog';
    }

    public function featureFlagKey(): string
    {
        return 'module.service_catalog';
    }

    public function isEnabled(?User $user = null): bool
    {
        if (! (bool) config('platform.extensions.service_catalog.enabled', true)) {
            return false;
        }

        $resolvedUser = $user ?? auth()->user();

        return app(FeatureFlagService::class)->isEnabled(
            $this->featureFlagKey(),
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
                'name' => 'services.view',
                'display_name' => 'Lihat Katalog Layanan & SOP',
                'module' => 'service_catalog',
                'action' => 'view',
            ],
            [
                'name' => 'services.manage',
                'display_name' => 'Kelola Katalog Layanan, Skema & SOP',
                'module' => 'service_catalog',
                'action' => 'manage',
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function sidebarItems(): array
    {
        $configured = config('sidebar', []);
        if (is_array($configured)) {
            foreach ($configured as $item) {
                if (($item['route'] ?? null) === 'admin.forms.services.index') {
                    return [];
                }
            }
        }

        if (! Route::has('admin.forms.services.index')) {
            return [];
        }

        return [
            [
                'menu_key' => 'services_catalog',
                'label' => 'Katalog Layanan',
                'icon' => 'ni ni-list-check',
                'route' => 'admin.forms.services.index',
                'routes' => [
                    'admin.forms.services.index',
                    'admin.forms.services.status',
                    'admin.forms.services.schema',
                    'admin.forms.services.status.service',
                ],
                'roles' => ['SUPER-ADMIN', 'ADMIN'],
                'permissions' => ['services.view', 'services.manage'],
                'feature' => $this->featureFlagKey(),
                'feature_flag' => $this->featureFlagKey(),
                'extension' => $this->key(),
            ],
        ];
    }

    public function registerFileManifests(RegisteredFileManifestRegistry $registry): void
    {
        // Service catalog stores structured metadata only; attached media belongs to FormSubmission/FormAnswer.
    }

    public function boot(): void
    {
        Gate::policy(ServiceCatalog::class, ServiceCatalogPolicy::class);
    }
}
