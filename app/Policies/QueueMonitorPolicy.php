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
        return $user->hasRole(['SUPER-ADMIN', 'ADMIN'])
            || $user->can('system.queue.view')
            || $user->can('system.queue.manage');
    }

    /**
     * Determine whether the user can manage (retry/delete) jobs.
     */
    public function manage(User $user): bool
    {
        return $user->hasRole('SUPER-ADMIN')
            || $user->can('system.queue.manage');
    }
}
