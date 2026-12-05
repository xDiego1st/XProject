<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class QueueMonitorPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view the queue monitor.
     * Accessible by Admin and Super Admin.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasRole(['SUPER-ADMIN', 'ADMIN']);
    }

    /**
     * Determine whether the user can manage (retry/delete) jobs.
     * Exclusive to Super Admin.
     */
    public function manage(User $user): bool
    {
        return $user->hasRole('SUPER-ADMIN');
    }
}
