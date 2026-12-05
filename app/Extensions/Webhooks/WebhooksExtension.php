<?php

declare(strict_types=1);

namespace App\Extensions\Webhooks;

use App\Extensions\Webhooks\Models\WebhookEndpoint;
use App\Extensions\Webhooks\Services\WebhookDispatcherService;
use App\Models\User;
use App\Platform\Contracts\PlatformExtensionContract;
use App\Platform\Contracts\RegisteredFileManifestRegistry;
use App\Platform\Iam\FeatureFlagService;
use App\Policies\WebhookPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

class WebhooksExtension implements PlatformExtensionContract
{
    public function key(): string
    {
        return 'webhooks';
    }

    public function isEnabled(?User $user = null): bool
    {
        if (! (bool) config('platform.extensions.webhooks.enabled', true)) {
            return false;
        }

        $resolvedUser = $user ?? auth()->user();

        return app(FeatureFlagService::class)->isEnabled(
            'module.webhooks',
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
                'name' => 'webhooks.view',
                'display_name' => 'Lihat Konfigurasi & Log Pengiriman Webhook',
                'module' => 'webhooks',
                'action' => 'view',
            ],
            [
                'name' => 'webhooks.manage',
                'display_name' => 'Kelola Endpoint, Rotasi Secret & Replay Webhook',
                'module' => 'webhooks',
                'action' => 'manage',
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function sidebarItems(): array
    {
        if (! Route::has('admin.system.webhooks.index')) {
            return [];
        }

        return [
            [
                'menu_key' => 'webhooks',
                'label' => 'Webhooks Hub',
                'icon' => 'ni ni-share-alt',
                'route' => 'admin.system.webhooks.index',
                'routes' => ['admin.system.webhooks.index'],
                'roles' => ['SUPER-ADMIN', 'ADMIN'],
                'permissions' => ['webhooks.view', 'webhooks.manage'],
                'feature' => 'module.webhooks',
                'feature_flag' => 'module.webhooks',
                'extension' => $this->key(),
            ],
        ];
    }

    public function registerFileManifests(RegisteredFileManifestRegistry $registry): void
    {
        // Outbound webhooks store encrypted endpoint metadata & JSON delivery logs only.
    }

    public function boot(): void
    {
        if (! app()->bound(WebhookDispatcherService::class)) {
            app()->singleton(WebhookDispatcherService::class);
        }

        Gate::policy(WebhookEndpoint::class, WebhookPolicy::class);
    }
}
