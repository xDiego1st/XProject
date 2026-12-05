<?php

declare(strict_types=1);

namespace App\Livewire\Partials;

use App\Models\User;
use App\Platform\Contracts\SidebarCounterRegistry;
use App\Platform\Settings\SidebarCounterBootstrap;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Lazy;
use Livewire\Attributes\On;
use Livewire\Component;

#[Lazy]
class SidebarCounterBadge extends Component
{
    public array $counterConfig = [];

    public ?int $count = null;

    public function mount(array $counterConfig): void
    {
        $this->counterConfig = $counterConfig;
        $this->count = $this->resolve();
    }

    public function placeholder(): string
    {
        return <<<'HTML'
        <div class="sidebar-counter-wrapper">
            <span class="nk-menu-badge sidebar-badge-shimmer" aria-hidden="true">&nbsp;&nbsp;&nbsp;</span>
        </div>
        HTML;
    }

    private function resolve(bool $force = false): int
    {
        if (empty($this->counterConfig['key']) && empty($this->counterConfig['model'])) {
            return 0;
        }

        $user = auth()->user();
        if (! $user instanceof User) {
            return 0;
        }

        $cacheKey = $this->buildCacheKey($user);

        if ($force) {
            $lock = Cache::lock("lock:{$cacheKey}", 5);
            if ($lock->get()) {
                try {
                    $fresh = $this->computeCount($user);
                    Cache::put($cacheKey, $fresh, 900);

                    return $fresh;
                } finally {
                    $lock->release();
                }
            }

            $cached = Cache::get($cacheKey);
            if ($cached !== null) {
                return (int) $cached;
            }
        }

        return (int) Cache::flexible($cacheKey, [180, 900], fn (): int => $this->computeCount($user));
    }

    private function buildCacheKey(User $user): string
    {
        $roleKey = $user->roles->pluck('name')->sort()->implode('-') ?: 'guest';
        $scope = $user->hasRole('SUPER-ADMIN') ? 'all' : 'usr_'.$user->id;
        $configHash = md5(json_encode($this->counterConfig) ?: '');

        return "sidebar.badge.v2.{$roleKey}.{$scope}.{$configHash}";
    }

    private function computeCount(User $user): int
    {
        $registry = app(SidebarCounterRegistry::class);
        SidebarCounterBootstrap::ensureRegistered($registry);

        $context = array_merge(
            is_array($this->counterConfig['context'] ?? null) ? $this->counterConfig['context'] : [],
            [
                'model' => $this->counterConfig['model'] ?? null,
                'filters' => $this->counterConfig['filters'] ?? [],
                'role_filters' => $this->counterConfig['role_filters'] ?? [],
            ]
        );

        $key = $this->counterConfig['key'] ?? null;
        if (is_string($key) && $key !== '' && $registry->has($key)) {
            return $registry->resolve($key, $user, $context);
        }

        if (! empty($context['model']) && $registry->has('model.generic')) {
            return $registry->resolve('model.generic', $user, $context);
        }

        return 0;
    }

    public function render()
    {
        return view('partials.sidebar-counter-badge');
    }

    #[On('refresh-sidebar-counters')]
    #[On('refreshSubmissionList')]
    #[On('submission-updated')]
    #[On('reloadTable')]
    #[On('manifest-updated')]
    public function refreshCounter(): void
    {
        $this->count = $this->resolve(true);
    }
}
