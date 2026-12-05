<?php

declare(strict_types=1);

namespace App\Livewire\Page\Login;

use App\Models\User;
use App\Platform\Contracts\DashboardWidgetContract;
use App\Platform\Contracts\DashboardWidgetRegistry;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use App\Services\DashboardService;
use Illuminate\Support\Facades\Cache;
use Livewire\Component;

class Dashboard extends Component
{
    use WithProgressiveDeferredLoad;

    public string $period = '7_days';

    /**
     * Request-scoped memoized analytics to avoid duplicate work between action and render().
     *
     * @var array<string, mixed>|null
     */
    protected ?array $resolvedAnalytics = null;

    public function mount(): void
    {
        abort_unless(auth()->check(), 403);

        $this->mountWithProgressiveDeferredLoad();
    }

    public function loadDataInit(): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        $this->readyToLoad = true;
        $analytics = app(DashboardService::class)->getAdaptiveAnalytics($user, $this->period);
        $this->resolvedAnalytics = $analytics;

        $this->dispatch('chartsUpdated', [
            'period' => $this->period,
            'charts' => $analytics['charts'] ?? [],
        ]);
    }

    public function setPeriod(string $period): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        $this->period = in_array($period, ['today', '7_days', '30_days', 'this_month', 'this_year'], true)
            ? $period
            : '7_days';
        $this->readyToLoad = true;

        $analytics = app(DashboardService::class)->getAdaptiveAnalytics($user, $this->period, true);
        $this->resolvedAnalytics = $analytics;

        $this->dispatch('chartsUpdated', [
            'period' => $this->period,
            'charts' => $analytics['charts'] ?? [],
        ]);
    }

    public function refreshDashboard(): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        $this->readyToLoad = true;
        Cache::forget('platform:dashboard:widgets:u:'.$user->id);
        $analytics = app(DashboardService::class)->getAdaptiveAnalytics($user, $this->period, true);
        $this->resolvedAnalytics = $analytics;

        $this->dispatch('chartsUpdated', [
            'period' => $this->period,
            'charts' => $analytics['charts'] ?? [],
        ]);

        $this->dispatch('alert', [
            'type' => 'success',
            'message' => 'Data dan visualisasi dashboard berhasil disegarkan!',
        ]);
    }

    public function render()
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        $user->loadMissing('roles');
        $adminLevel = (int) config('platform.role_scale.ADMIN', 80);
        $isSuperAdmin = $user->hasRole('SUPER-ADMIN') || $user->highestRoleLevel() >= (int) config('platform.role_scale.SUPER-ADMIN', 100);
        $isCommandCenter = $isSuperAdmin || $user->hasRole('ADMIN') || $user->highestRoleLevel() >= $adminLevel;

        if ($this->readyToLoad) {
            $dashboardService = app(DashboardService::class);
            $analytics = $this->resolvedAnalytics ?? $dashboardService->getAdaptiveAnalytics($user, $this->period);
            $shortcuts = $dashboardService->getAuthorizedShortcuts($user);
            $canViewSystemHealth = (bool) ($analytics['scopes']['system_health'] ?? false);
            $registeredWidgets = Cache::remember(
                'platform:dashboard:widgets:u:'.$user->id,
                60,
                static fn (): array => array_map(
                    static fn (DashboardWidgetContract $widget): array => [
                        'key' => $widget->key(),
                        'title' => $widget->title(),
                        'view' => $widget->view(),
                        'data' => $widget->data($user),
                    ],
                    app(DashboardWidgetRegistry::class)->all($user)
                )
            );
        } else {
            $analytics = null;
            $shortcuts = ['banners' => [], 'quickLinks' => []];
            $canViewSystemHealth = false;
            $registeredWidgets = [];
        }

        return view('livewire.page.login.dashboard', [
            'analytics' => $analytics,
            'shortcuts' => $shortcuts,
            'isCommandCenter' => $isCommandCenter,
            'canViewSystemHealth' => $canViewSystemHealth,
            'registeredWidgets' => $registeredWidgets,
        ])->layout('layouts.base')->layoutData([
            'title' => $isCommandCenter ? 'Command Center Eksekutif' : 'Workspace Pengguna',
        ]);
    }
}
