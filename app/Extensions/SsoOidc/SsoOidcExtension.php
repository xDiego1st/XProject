<?php

declare(strict_types=1);

namespace App\Extensions\SsoOidc;

use App\Extensions\SsoOidc\Models\SsoOidcProvider;
use App\Extensions\SsoOidc\Services\OidcClientService;
use App\Models\User;
use App\Platform\Contracts\PlatformExtensionContract;
use App\Platform\Contracts\RegisteredFileManifestRegistry;
use App\Platform\Iam\FeatureFlagService;
use App\Policies\SsoOidcPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

class SsoOidcExtension implements PlatformExtensionContract
{
    public function key(): string
    {
        return 'sso_oidc';
    }

    public function isEnabled(?User $user = null): bool
    {
        // DEC-12: Opt-in extension, disabled by default unless explicitly activated via EXT_SSO_OIDC_ENABLED=true.
        if (! (bool) config('platform.extensions.sso_oidc.enabled', false)) {
            return false;
        }

        $resolvedUser = $user ?? auth()->user();

        return app(FeatureFlagService::class)->isEnabled(
            'module.sso_oidc',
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
                'name' => 'sso_oidc.manage',
                'display_name' => 'Kelola Provider Enterprise SSO / OIDC',
                'module' => 'sso_oidc',
                'action' => 'manage',
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function sidebarItems(): array
    {
        if (! Route::has('admin.system.sso-oidc.index')) {
            return [];
        }

        return [
            [
                'menu_key' => 'sso_oidc',
                'label' => 'Enterprise SSO (OIDC)',
                'icon' => 'ni ni-shield-star',
                'route' => 'admin.system.sso-oidc.index',
                'routes' => ['admin.system.sso-oidc.index'],
                'roles' => ['SUPER-ADMIN'],
                'permissions' => ['sso_oidc.manage'],
                'feature' => 'module.sso_oidc',
                'feature_flag' => 'module.sso_oidc',
                'extension' => $this->key(),
            ],
        ];
    }

    public function registerFileManifests(RegisteredFileManifestRegistry $registry): void
    {
        // SSO OIDC extension stores encrypted IdP credentials and identity links only.
    }

    public function boot(): void
    {
        if (! app()->bound(OidcClientService::class)) {
            app()->singleton(OidcClientService::class);
        }

        Gate::policy(SsoOidcProvider::class, SsoOidcPolicy::class);
    }
}
