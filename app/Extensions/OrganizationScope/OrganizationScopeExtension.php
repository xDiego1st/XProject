<?php

declare(strict_types=1);

namespace App\Extensions\OrganizationScope;

use App\Extensions\Campaigns\CampaignService;
use App\Extensions\OrganizationScope\Audience\OrganizationUnitAudienceExtension;
use App\Extensions\OrganizationScope\Models\OrganizationUnit;
use App\Extensions\OrganizationScope\Services\OrganizationScopeService;
use App\Models\User;
use App\Platform\Contracts\PlatformExtensionContract;
use App\Platform\Contracts\RegisteredFileManifestRegistry;
use App\Platform\Iam\FeatureFlagService;
use App\Policies\OrganizationUnitPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

class OrganizationScopeExtension implements PlatformExtensionContract
{
    public function key(): string
    {
        return 'organization_scope';
    }

    public function isEnabled(?User $user = null): bool
    {
        if (! (bool) config('platform.extensions.organization_scope.enabled', true)) {
            return false;
        }

        $resolvedUser = $user ?? auth()->user();

        return app(FeatureFlagService::class)->isEnabled(
            'module.organization_scope',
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
                'name' => 'organization_scope.view',
                'display_name' => 'Lihat Struktur Unit Organisasi',
                'module' => 'organization_scope',
                'action' => 'view',
            ],
            [
                'name' => 'organization_scope.manage',
                'display_name' => 'Kelola Struktur Unit Organisasi',
                'module' => 'organization_scope',
                'action' => 'manage',
            ],
            [
                'name' => 'iam.scopes.view',
                'display_name' => 'Lihat Cakupan Data Pengguna',
                'module' => 'organization_scope',
                'action' => 'view',
            ],
            [
                'name' => 'iam.scopes.manage',
                'display_name' => 'Kelola Cakupan Data Pengguna',
                'module' => 'organization_scope',
                'action' => 'manage',
            ],
            [
                'name' => 'iam.scopes.bypass',
                'display_name' => 'Bypass Batasan Data Scope (Lihat Semua Unit)',
                'module' => 'organization_scope',
                'action' => 'bypass',
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function sidebarItems(): array
    {
        if (! Route::has('admin.system.organization-units.index')) {
            return [];
        }

        return [
            [
                'menu_key' => 'organization_units',
                'label' => 'Unit Organisasi',
                'icon' => 'ni ni-building',
                'route' => 'admin.system.organization-units.index',
                'routes' => ['admin.system.organization-units.index'],
                'roles' => ['SUPER-ADMIN', 'ADMIN'],
                'permissions' => ['organization_scope.view', 'organization_scope.manage'],
                'feature' => 'module.organization_scope',
                'feature_flag' => 'module.organization_scope',
                'extension' => $this->key(),
            ],
        ];
    }

    public function registerFileManifests(RegisteredFileManifestRegistry $registry): void
    {
        // OrganizationScope stores hierarchical unit & scope metadata only.
    }

    public function boot(): void
    {
        if (! app()->bound(OrganizationScopeService::class)) {
            app()->singleton(OrganizationScopeService::class);
        }

        Gate::policy(OrganizationUnit::class, OrganizationUnitPolicy::class);

        // Register NotificationAudienceExtensionContract on CampaignService when Campaigns extension is available.
        if (class_exists(CampaignService::class)) {
            $audienceExtension = new OrganizationUnitAudienceExtension;
            app()->afterResolving(CampaignService::class, static function (CampaignService $service) use ($audienceExtension): void {
                $service->registerAudienceExtension($audienceExtension);
            });

            if (app()->resolved(CampaignService::class)) {
                app(CampaignService::class)->registerAudienceExtension($audienceExtension);
            }
        }
    }
}
