<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class AuditTrailPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->hasRole('SUPER-ADMIN')
            || $user->can('audit.logs.view');
    }

    public function export(User $user): bool
    {
        return $user->hasRole('SUPER-ADMIN')
            || $user->can('audit.logs.export');
    }
}
