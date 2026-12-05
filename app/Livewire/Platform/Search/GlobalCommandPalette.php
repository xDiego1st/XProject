<?php

declare(strict_types=1);

namespace App\Livewire\Platform\Search;

use App\Models\User;
use App\Platform\Search\GlobalSearchRegistry;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

class GlobalCommandPalette extends Component
{
    public bool $isOpen = false;

    public string $query = '';

    #[On('open-command-palette')]
    public function open(): void
    {
        if (! Auth::check()) {
            return;
        }

        $this->isOpen = true;
    }

    public function close(): void
    {
        $this->isOpen = false;
        $this->query = '';
    }

    public function render()
    {
        $groups = [];
        $user = Auth::user();

        if ($this->isOpen && $user instanceof User) {
            $groups = app(GlobalSearchRegistry::class)->search($this->query, $user, 5);
        }

        return view('livewire.platform.search.global-command-palette', [
            'groups' => $groups,
        ]);
    }
}
