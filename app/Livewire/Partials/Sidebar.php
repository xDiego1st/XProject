<?php

declare(strict_types=1);

namespace App\Livewire\Partials;

use App\Platform\Settings\SidebarService;
use Livewire\Component;

class Sidebar extends Component
{
    public array $menus = [];

    public bool $countersLoaded = false;

    public string $menuLocale = '';

    public function mount(SidebarService $sidebarService): void
    {
        $this->menuLocale = app()->getLocale();
        $this->menus = $sidebarService->build(false);
    }

    public function render()
    {
        $currentLocale = app()->getLocale();
        if ($this->menuLocale !== $currentLocale || $this->menus === []) {
            $this->menuLocale = $currentLocale;
            $this->menus = app(SidebarService::class)->build(false);
        }

        return view('partials.sidebar');
    }
}
