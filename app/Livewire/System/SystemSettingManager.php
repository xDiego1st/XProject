<?php

namespace App\Livewire\System;

use Livewire\Component;

class SystemSettingManager extends Component
{
    public function render()
    {
        return view('livewire.system.system-setting-manager')
            ->layout('layouts.base')
            ->layoutData(['title' => 'Sistem Settings']);
    }
}
