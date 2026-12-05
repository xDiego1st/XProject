<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class NotificationCenterPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view the notification center.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasRole(['SUPER-ADMIN', 'ADMIN'])
            || $user->can('notifications.manage');
    }

    /**
     * Determine whether the user can broadcast messages.
     */
    public function broadcast(User $user): bool
    {
        return $user->hasRole('SUPER-ADMIN')
            || $user->can('notifications.manage');
    }
}
