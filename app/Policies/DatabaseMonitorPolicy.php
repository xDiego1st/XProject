<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class DatabaseMonitorPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->hasRole('SUPER-ADMIN')
            || $user->can('system.database.view')
            || $user->can('system.database.manage');
    }

    public function view(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function manage(User $user): bool
    {
        return $user->hasRole('SUPER-ADMIN')
            || $user->can('system.database.manage');
    }

    public function killConnection(User $user): bool
    {
        return $this->manage($user);
    }

    public function vacuum(User $user): bool
    {
        return $this->manage($user);
    }
}
