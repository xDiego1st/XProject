<?php

declare(strict_types=1);

namespace App\Livewire\Partials;

use App\Platform\Settings\SidebarService;
use Livewire\Component;

class Sidebar extends Component
{
    public array $menus = [];

    public bool $countersLoaded = false;

    public function mount(SidebarService $sidebarService): void
    {
        $this->menus = $sidebarService->build(false);
    }

    public function render()
    {
        return view('partials.sidebar');
    }
}
