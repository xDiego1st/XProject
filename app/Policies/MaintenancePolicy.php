<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class MaintenancePolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->hasRole('SUPER-ADMIN')
            || $user->can('system.maintenance.manage');
    }

    public function manage(User $user): bool
    {
        return $user->hasRole('SUPER-ADMIN')
            || $user->can('system.maintenance.manage');
    }
}
