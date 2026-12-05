<?php

namespace App\Support;

use App\Models\User;

class ScopeUser
{
    /**
     * Cek apakah $user boleh mengakses resource target.
     */
    public static function canAccess(User $user, object $target): bool
    {
        if ($user->hasAnyRole(['SUPER-ADMIN', 'ADMIN'])) {
            return true;
        }

        if ($user->hasRole('USER')) {
            if (isset($target->created_by) || (method_exists($target, 'getAttribute') && $target->getAttribute('created_by') !== null)) {
                $createdBy = $target->created_by ?? $target->getAttribute('created_by');

                return (int) $createdBy === (int) $user->id;
            }

            return true;
        }

        return $user->highestRoleLevel() >= config('platform.role_scale.MANAGER', 50);
    }

    public static function canManageChildUser(User $actor, User $target): bool
    {
        if ($actor->id === $target->id) {
            return false;
        }

        if ($target->hasRole('SUPER-ADMIN') && ! $actor->hasRole('SUPER-ADMIN')) {
            return false;
        }

        if ($actor->hasRole('SUPER-ADMIN')) {
            return true;
        }

        if ($actor->hasRole('ADMIN')) {
            return true;
        }

        return $actor->highestRoleLevel() > $target->highestRoleLevel();
    }
}
