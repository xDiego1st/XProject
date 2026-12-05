<?php

namespace App\Livewire\Components\Dashboard;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class WelcomeBanner extends Component
{
    public function render()
    {
        $user = Auth::user();

        $roleClass = 'banner-default';
        if ($user && $user->isAdministrativeUser()) {
            $roleClass = 'banner-admin';
        } elseif ($user && $user->hasRole('USER')) {
            $roleClass = 'banner-user';
        }

        return view('livewire.components.dashboard.welcome-banner', [
            'user' => $user,
            'roleClass' => $roleClass,
        ]);
    }
}
