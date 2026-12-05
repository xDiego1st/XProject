<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class SecurityCenterPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->hasRole('SUPER-ADMIN')
            || $user->can('security.center.view')
            || $user->can('security.center.manage');
    }

    public function manage(User $user): bool
    {
        return $user->hasRole('SUPER-ADMIN')
            || $user->can('security.center.manage');
    }

    public function manageSessions(User $user): bool
    {
        return $user->hasRole('SUPER-ADMIN')
            || $user->can('security.sessions.manage');
    }
}
