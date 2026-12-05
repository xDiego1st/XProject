<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Platform\System\Backup\Backup;
use Illuminate\Auth\Access\HandlesAuthorization;

class BackupPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->hasRole('SUPER-ADMIN')
            || $user->can('system.backup.view')
            || $user->can('system.backup.manage');
    }

    public function view(User $user, ?Backup $backup = null): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasRole('SUPER-ADMIN')
            || $user->can('system.backup.manage');
    }

    public function update(User $user, ?Backup $backup = null): bool
    {
        return $user->hasRole('SUPER-ADMIN')
            || $user->can('system.backup.manage');
    }

    public function delete(User $user, ?Backup $backup = null): bool
    {
        return $user->hasRole('SUPER-ADMIN')
            || $user->can('system.backup.manage');
    }

    public function restore(User $user, ?Backup $backup = null): bool
    {
        return $user->hasRole('SUPER-ADMIN')
            || $user->can('system.backup.manage');
    }
}
