<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ScheduledTaskLog;
use App\Models\User;

class ScheduledTaskLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('SUPER-ADMIN')
            || $user->can('system.scheduler.view')
            || $user->can('system.scheduler.run');
    }

    public function view(User $user, ScheduledTaskLog $scheduledTaskLog): bool
    {
        return $user->hasRole('SUPER-ADMIN')
            || $user->can('system.scheduler.view');
    }

    public function create(User $user): bool
    {
        return $user->hasRole('SUPER-ADMIN')
            || $user->can('system.scheduler.run');
    }

    public function update(User $user, ScheduledTaskLog $scheduledTaskLog): bool
    {
        return $user->hasRole('SUPER-ADMIN')
            || $user->can('system.scheduler.run');
    }

    public function delete(User $user, ScheduledTaskLog $scheduledTaskLog): bool
    {
        return $user->hasRole('SUPER-ADMIN')
            || $user->can('system.scheduler.run');
    }

    public function restore(User $user, ScheduledTaskLog $scheduledTaskLog): bool
    {
        return $user->hasRole('SUPER-ADMIN')
            || $user->can('system.scheduler.run');
    }

    public function forceDelete(User $user, ScheduledTaskLog $scheduledTaskLog): bool
    {
        return $user->hasRole('SUPER-ADMIN')
            || $user->can('system.scheduler.run');
    }
}
