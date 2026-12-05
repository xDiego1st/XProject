<?php

declare(strict_types=1);

namespace App\Extensions\VisitorAndShortUrl;

use App\Console\Commands\PruneVisitorLogsCommand;
use App\Extensions\VisitorAndShortUrl\Widgets\VisitorTrendWidget;
use App\Models\User;
use App\Platform\Contracts\DashboardWidgetRegistry;
use App\Platform\Contracts\PlatformExtensionContract;
use App\Platform\Contracts\RegisteredFileManifestRegistry;
use App\Platform\Iam\FeatureFlagService;
use App\Services\System\VisitorService;
use Illuminate\Console\Application as Artisan;
use Illuminate\Support\Facades\Route;

class VisitorAnalyticsExtension implements PlatformExtensionContract
{
    public function key(): string
    {
        return 'visitor_analytics';
    }

    public function isEnabled(?User $user = null): bool
    {
        if (! (bool) config('platform.extensions.visitor_analytics.enabled', true)) {
            return false;
        }

        $resolvedUser = $user ?? auth()->user();

        return app(FeatureFlagService::class)->isEnabled(
            'module.visitor_analytics',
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
                'name' => 'visitor.view',
                'display_name' => 'Lihat Analitik Pengunjung & Perangkat',
                'module' => 'visitor_analytics',
                'action' => 'view',
            ],
            [
                'name' => 'visitor.manage',
                'display_name' => 'Kelola & Bersihkan Log Analitik Pengunjung',
                'module' => 'visitor_analytics',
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
                if (($item['route'] ?? null) === 'admin.system.visitor-device.index') {
                    return [];
                }
                foreach ($item['children'] ?? [] as $child) {
                    if (($child['route'] ?? null) === 'admin.system.visitor-device.index') {
                        return [];
                    }
                }
            }
        }

        if (! Route::has('admin.system.visitor-device.index')) {
            return [];
        }

        return [
            [
                'menu_key' => 'visitor_device',
                'label' => 'Visitor & Devices',
                'icon' => 'ni ni-monitor',
                'route' => 'admin.system.visitor-device.index',
                'routes' => ['admin.system.visitor-device.index'],
                'roles' => ['SUPER-ADMIN'],
                'permissions' => ['visitor.view', 'visitor.manage'],
                'feature' => 'module.visitor_analytics',
                'feature_flag' => 'module.visitor_analytics',
                'extension' => $this->key(),
            ],
        ];
    }

    public function registerFileManifests(RegisteredFileManifestRegistry $registry): void
    {
        // Visitor analytics persists structured telemetry rows only.
    }

    public function boot(): void
    {
        if (! app()->bound(VisitorService::class)) {
            app()->singleton(VisitorService::class);
        }

        if (app()->bound(DashboardWidgetRegistry::class)) {
            app(DashboardWidgetRegistry::class)->register(VisitorTrendWidget::class);
        }

        if (app()->runningInConsole()) {
            Artisan::starting(static function (Artisan $artisan): void {
                $artisan->resolve(PruneVisitorLogsCommand::class);
            });
        }
    }
}
