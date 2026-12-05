<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class SystemSettingPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->hasRole('SUPER-ADMIN')
            || $user->can('settings.view')
            || $user->can('settings.manage');
    }

    public function create(User $user): bool
    {
        return $user->hasRole('SUPER-ADMIN')
            || $user->can('settings.manage');
    }

    public function update(User $user): bool
    {
        return $user->hasRole('SUPER-ADMIN')
            || $user->can('settings.manage');
    }

    public function delete(User $user): bool
    {
        return $user->hasRole('SUPER-ADMIN')
            || $user->can('settings.manage');
    }
}
