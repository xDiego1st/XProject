<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class StoragePolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->hasRole('SUPER-ADMIN')
            || $user->can('storage.center.view')
            || $user->can('storage.center.manage');
    }

    public function manage(User $user): bool
    {
        return $user->hasRole('SUPER-ADMIN')
            || $user->can('storage.center.manage');
    }
}
