<?php

declare(strict_types=1);

namespace App\Livewire\Platform\Settings;

use App\Platform\Settings\SmartNavigationService;
use App\Providers\PlatformExtensionsServiceProvider;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Locked;
use Livewire\Component;

class SmartNavigationSettings extends Component
{
    use AuthorizesRequests;

    public string $search = '';

    public string $filterLayout = 'all';

    public array $rules = [];

    public array $sidebarItems = [];

    public bool $editModalOpen = false;

    #[Locked]
    public ?string $editingRoute = null;

    public string $editingTitle = '';

    public string $editingLayout = 'different';

    public string $editingLayoutName = '';

    public string $editingDesc = '';

    public bool $editingEnabled = true;

    public bool $editingAllowNewTab = true;

    public bool $editingAllowSameTab = true;

    protected array $rulesValidation = [
        'editingTitle' => 'required|string|max:100',
        'editingLayout' => 'required|in:map,public,fullscreen,different',
        'editingLayoutName' => 'required|string|max:100',
        'editingDesc' => 'required|string|max:500',
        'editingEnabled' => 'boolean',
        'editingAllowNewTab' => 'boolean',
        'editingAllowSameTab' => 'boolean',
    ];

    public function mount(): void
    {
        $this->authorize('settings.manage');
        $this->loadData();
    }

    public function loadData(): void
    {
        $this->sidebarItems = $this->collectSidebarRoutes();
        $this->rules = $this->mergeInlineConfirmDefaults(SmartNavigationService::getAllRules());
    }

    /**
     * Scan config/sidebar.php + registered extension sidebar items and extract all navigable leaf routes.
     *
     * @return array<string, array<string, mixed>>
     */
    private function collectSidebarRoutes(): array
    {
        $config = config('sidebar', []);
        if (! is_array($config)) {
            $config = [];
        }

        if (app()->bound(PlatformExtensionsServiceProvider::class)) {
            $extensionItems = app(PlatformExtensionsServiceProvider::class)->sidebarItems();
            if (! empty($extensionItems)) {
                $config = array_merge($config, $extensionItems);
            }
        }

        $items = [];
        $currentHeading = 'Umum';

        $walk = static function (array $menuList, string $heading) use (&$walk, &$items): void {
            foreach ($menuList as $item) {
                if (isset($item['heading'])) {
                    $heading = (string) $item['heading'];

                    continue;
                }

                $hasChildren = ! empty($item['children']) && is_array($item['children']);
                $route = $item['route'] ?? null;

                if (! empty($route) && ! $hasChildren) {
                    $items[$route] = [
                        'route' => $route,
                        'label' => $item['label'] ?? $route,
                        'icon' => $item['icon'] ?? 'ni ni-arrow-right',
                        'heading' => $heading,
                        'desc' => $item['desc'] ?? '',
                        'inline_confirm' => $item['navigation_confirm'] ?? null,
                    ];
                }

                if ($hasChildren) {
                    $walk($item['children'], $heading);
                }
            }
        };

        $walk($config, $currentHeading);

        return $items;
    }

    /**
     * @param  array<string, array<string, mixed>>  $rules
     * @return array<string, array<string, mixed>>
     */
    private function mergeInlineConfirmDefaults(array $rules): array
    {
        foreach ($this->sidebarItems as $route => $item) {
            if (! isset($rules[$route]) && ! empty($item['inline_confirm']) && is_array($item['inline_confirm'])) {
                $rules[$route] = array_merge([
                    'enabled' => true,
                    'layout' => 'different',
                    'layout_name' => 'Tata Letak Khusus',
                    'title' => $item['label'] ?? $route,
                    'desc' => $item['desc'] ?? 'Halaman ini menggunakan antarmuka dan struktur navigasi tersendiri.',
                    'allow_new_tab' => true,
                    'allow_same_tab' => true,
                ], $item['inline_confirm']);
            }
        }

        return $rules;
    }

    public function toggleStatus(string $route): void
    {
        $this->authorize('settings.manage');

        if (! isset($this->sidebarItems[$route])) {
            return;
        }

        $currentRule = $this->rules[$route] ?? [
            'enabled' => false,
            'layout' => 'different',
            'layout_name' => 'Tata Letak Khusus',
            'title' => $this->sidebarItems[$route]['label'],
            'desc' => 'Halaman ini menggunakan antarmuka dan struktur navigasi tersendiri.',
            'allow_new_tab' => true,
            'allow_same_tab' => true,
        ];

        $currentRule['enabled'] = ! ($currentRule['enabled'] ?? false);
        $this->rules[$route] = $currentRule;

        SmartNavigationService::saveRules($this->rules);
        $this->rules = $this->mergeInlineConfirmDefaults(SmartNavigationService::getAllRules());

        $statusText = $currentRule['enabled'] ? 'diaktifkan' : 'dinonaktifkan';
        $this->dispatch('toastMagic', status: 'success', title: 'Berhasil', message: "Konfirmasi navigasi untuk '{$this->sidebarItems[$route]['label']}' berhasil {$statusText}.");
    }

    public function openEdit(string $route): void
    {
        $this->authorize('settings.manage');

        $item = $this->sidebarItems[$route] ?? null;
        if (! $item) {
            return;
        }

        $rule = $this->rules[$route] ?? [
            'enabled' => true,
            'layout' => 'different',
            'layout_name' => 'Tata Letak Khusus',
            'title' => $item['label'],
            'desc' => 'Halaman ini menggunakan antarmuka khusus yang berbeda dari tampilan admin utama.',
            'allow_new_tab' => true,
            'allow_same_tab' => true,
        ];

        $this->editingRoute = $route;
        $this->editingTitle = (string) ($rule['title'] ?? $item['label']);
        $this->editingLayout = (string) ($rule['layout'] ?? 'different');
        $this->editingLayoutName = (string) ($rule['layout_name'] ?? 'Tata Letak Khusus');
        $this->editingDesc = (string) ($rule['desc'] ?? '');
        $this->editingEnabled = (bool) ($rule['enabled'] ?? true);
        $this->editingAllowNewTab = (bool) ($rule['allow_new_tab'] ?? true);
        $this->editingAllowSameTab = (bool) ($rule['allow_same_tab'] ?? true);

        $this->editModalOpen = true;
        $this->dispatch('select2:sync-values');
    }

    public function closeEdit(): void
    {
        $this->editModalOpen = false;
        $this->editingRoute = null;
    }

    public function saveEdit(): void
    {
        $this->authorize('settings.manage');
        $this->validate($this->rulesValidation);

        if (! $this->editingRoute) {
            return;
        }

        $this->rules[$this->editingRoute] = [
            'enabled' => $this->editingEnabled,
            'layout' => $this->editingLayout,
            'layout_name' => $this->editingLayoutName,
            'title' => $this->editingTitle,
            'desc' => $this->editingDesc,
            'allow_new_tab' => $this->editingAllowNewTab,
            'allow_same_tab' => $this->editingAllowSameTab,
        ];

        SmartNavigationService::saveRules($this->rules);
        $this->rules = $this->mergeInlineConfirmDefaults(SmartNavigationService::getAllRules());

        $this->closeEdit();

        $this->dispatch('toastMagic', status: 'success', title: 'Berhasil', message: 'Pengaturan konfirmasi navigasi berhasil disimpan.');
    }

    public function resetDefaults(): void
    {
        $this->authorize('settings.manage');

        SmartNavigationService::resetToDefaults();
        $this->loadData();

        $this->dispatch('toastMagic', status: 'info', title: 'Direset', message: 'Seluruh aturan konfirmasi navigasi dikembalikan ke default sistem.');
    }

    public function render()
    {
        $filtered = collect($this->sidebarItems)->filter(function ($item): bool {
            if ($this->search !== '') {
                $term = strtolower($this->search);
                $matchesLabel = str_contains(strtolower((string) $item['label']), $term);
                $matchesRoute = str_contains(strtolower((string) $item['route']), $term);
                $matchesHeading = str_contains(strtolower((string) $item['heading']), $term);
                if (! $matchesLabel && ! $matchesRoute && ! $matchesHeading) {
                    return false;
                }
            }

            if ($this->filterLayout === 'active') {
                return ! empty($this->rules[$item['route']]['enabled']);
            }
            if ($this->filterLayout === 'inactive') {
                return empty($this->rules[$item['route']]['enabled']);
            }
            if (in_array($this->filterLayout, ['map', 'public', 'fullscreen', 'different'], true)) {
                $ruleLayout = $this->rules[$item['route']]['layout'] ?? null;

                return $ruleLayout === $this->filterLayout;
            }

            return true;
        });

        return view('livewire.platform.settings.smart-navigation-settings', [
            'items' => $filtered,
            'totalActive' => collect($this->sidebarItems)->filter(fn ($i) => ! empty($this->rules[$i['route']]['enabled']))->count(),
            'totalRoutes' => count($this->sidebarItems),
        ]);
    }
}
