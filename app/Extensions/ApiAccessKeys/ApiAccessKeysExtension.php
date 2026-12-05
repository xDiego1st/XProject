<?php

declare(strict_types=1);

namespace App\Extensions\ApiAccessKeys;

use App\Models\User;
use App\Platform\Contracts\PlatformExtensionContract;
use App\Platform\Contracts\RegisteredFileManifestRegistry;
use App\Platform\Iam\FeatureFlagService;
use App\Policies\PersonalAccessTokenPolicy;
use App\Services\System\AccessKeyService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\PersonalAccessToken;

class ApiAccessKeysExtension implements PlatformExtensionContract
{
    public function key(): string
    {
        return 'api_access_keys';
    }

    public function name(): string
    {
        return 'API Access Keys';
    }

    public function featureFlagKey(): string
    {
        return 'module.api_access_keys';
    }

    public function isEnabled(?User $user = null): bool
    {
        if (! (bool) config('platform.extensions.api_access_keys.enabled', true)) {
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
                'name' => 'access-keys.view',
                'display_name' => 'Lihat API Access Keys',
                'module' => 'api_access_keys',
                'action' => 'view',
            ],
            [
                'name' => 'access-keys.manage',
                'display_name' => 'Kelola Semua API Access Keys',
                'module' => 'api_access_keys',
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
                if (($item['route'] ?? null) === 'admin.system.access-keys.index') {
                    return [];
                }

                foreach (($item['children'] ?? []) as $child) {
                    if (($child['route'] ?? null) === 'admin.system.access-keys.index') {
                        return [];
                    }
                }
            }
        }

        if (! Route::has('admin.system.access-keys.index')) {
            return [];
        }

        return [
            [
                'menu_key' => 'access_keys',
                'label' => 'Access Key Management',
                'icon' => 'ni ni-lock-alt',
                'route' => 'admin.system.access-keys.index',
                'routes' => ['admin.system.access-keys.index'],
                'roles' => ['SUPER-ADMIN'],
                'permissions' => ['access-keys.view', 'access-keys.manage'],
                'feature' => $this->featureFlagKey(),
                'feature_flag' => $this->featureFlagKey(),
                'extension' => $this->key(),
            ],
        ];
    }

    public function registerFileManifests(RegisteredFileManifestRegistry $registry): void
    {
        // API access keys do not persist files on disk.
    }

    public function boot(): void
    {
        Gate::policy(PersonalAccessToken::class, PersonalAccessTokenPolicy::class);

        if (! app()->bound(AccessKeyService::class)) {
            app()->singleton(AccessKeyService::class);
        }
    }
}
