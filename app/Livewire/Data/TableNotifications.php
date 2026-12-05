<?php

namespace App\Livewire\Data;

use App\Traits\WithCustomPagination;
use Livewire\Component;

class TableNotifications extends Component
{
    use WithCustomPagination;

    public function render()
    {
        return view('livewire.data.table-notifications');
    }
}
