<?php

namespace App\Livewire\Page\Login;

use Livewire\Attributes\Locked;
use Livewire\Component;

class PageUserList extends Component
{
    #[Locked]
    public $role;

    public function mount($slug)
    {
        $this->role = strtoupper($slug);
    }

    public function render()
    {
        return view('livewire.page.login.page-user-list')->layout('layouts.base')->layoutData(
            [
                'title' => 'Daftar Pengguna',
            ]
        );
    }
}
