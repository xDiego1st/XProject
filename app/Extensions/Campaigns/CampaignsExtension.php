<?php

declare(strict_types=1);

namespace App\Extensions\Campaigns;

use App\Extensions\Campaigns\Console\DispatchScheduledCampaignsCommand;
use App\Platform\Contracts\PlatformExtensionContract;
use App\Platform\Contracts\RegisteredFileManifestRegistry;
use App\Platform\Iam\FeatureFlagService;
use Illuminate\Console\Application as Artisan;

class CampaignsExtension implements PlatformExtensionContract
{
    public function key(): string
    {
        return 'campaigns';
    }

    public function isEnabled(): bool
    {
        if (! (bool) config('platform.extensions.campaigns.enabled', true)) {
            return false;
        }

        return app(FeatureFlagService::class)->isEnabled('module.campaigns');
    }

    /**
     * @return array<int, string|array<string, mixed>>
     */
    public function permissions(): array
    {
        return [
            [
                'name' => 'campaigns.view',
                'display_name' => 'Lihat Kampanye Notifikasi',
                'module' => 'campaigns',
                'action' => 'view',
            ],
            [
                'name' => 'campaigns.manage',
                'display_name' => 'Kelola & Kirim Kampanye Notifikasi',
                'module' => 'campaigns',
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
                if (($item['route'] ?? null) === 'admin.extensions.campaigns.index') {
                    return [];
                }
            }
        }

        return [
            [
                'menu_key' => 'campaigns',
                'label' => 'Campaigns',
                'icon' => 'ni ni-send-alt',
                'route' => 'admin.extensions.campaigns.index',
                'routes' => ['admin.extensions.campaigns.index'],
                'roles' => ['SUPER-ADMIN', 'ADMIN'],
                'permissions' => ['campaigns.view', 'campaigns.manage'],
                'feature' => 'module.campaigns',
                'feature_flag' => 'module.campaigns',
                'extension' => 'campaigns',
            ],
        ];
    }

    public function registerFileManifests(RegisteredFileManifestRegistry $registry): void
    {
        // Campaigns extension does not persist user-uploaded media files.
    }

    public function boot(): void
    {
        if (! app()->bound(CampaignService::class)) {
            app()->singleton(CampaignService::class);
        }

        if (app()->runningInConsole()) {
            Artisan::starting(static function (Artisan $artisan): void {
                $artisan->resolve(DispatchScheduledCampaignsCommand::class);
            });
        }
    }
}
