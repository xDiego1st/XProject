<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\DinamisForm\FormAnswer;
use App\Models\User;
use App\Support\ScopeUser;
use Illuminate\Auth\Access\HandlesAuthorization;
use Throwable;

class FormAnswerPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->hasRole('SUPER-ADMIN')
            || $user->can('formanswer.view');
    }

    public function view(User $user, FormAnswer $formAnswer): bool
    {
        if ($user->hasRole('SUPER-ADMIN')) {
            return true;
        }

        if (! $user->can('formanswer.view') && ! $user->hasRole('USER')) {
            return false;
        }

        return $this->canAccessWithinScope($user, $formAnswer);
    }

    public function create(User $user): bool
    {
        return $user->hasRole('SUPER-ADMIN')
            || $user->can('formanswer.create');
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function store(User $user, array $payload = []): bool
    {
        if ($user->hasRole('SUPER-ADMIN')) {
            return true;
        }

        if (! $user->can('formanswer.create')) {
            return false;
        }

        $ownerId = $payload['created_by'] ?? $user->id;

        if ($user->hasRole('USER') && ! $user->hasAnyRole(['SUPER-ADMIN', 'ADMIN', 'MANAGER'])) {
            return (int) $ownerId === (int) $user->id;
        }

        $target = (object) array_merge($payload, [
            'created_by' => $ownerId,
        ]);

        return $this->canAccessWithinScope($user, $target);
    }

    public function update(User $user, FormAnswer $formAnswer): bool
    {
        if ($user->hasRole('SUPER-ADMIN')) {
            return true;
        }

        if ($user->hasRole('USER') && ! $user->hasAnyRole(['SUPER-ADMIN', 'ADMIN', 'MANAGER'])) {
            return (int) $formAnswer->created_by === (int) $user->id;
        }

        return $user->can('formanswer.update') && $this->canAccessWithinScope($user, $formAnswer);
    }

    public function delete(User $user, FormAnswer $formAnswer): bool
    {
        if ($user->hasRole('SUPER-ADMIN')) {
            return true;
        }

        if ($user->hasRole('USER') && ! $user->hasAnyRole(['SUPER-ADMIN', 'ADMIN', 'MANAGER'])) {
            return (int) $formAnswer->created_by === (int) $user->id;
        }

        return $user->can('formanswer.delete') && $this->canAccessWithinScope($user, $formAnswer);
    }

    public function verify(User $user, FormAnswer $formAnswer): bool
    {
        if (! $user->hasAnyRole(['SUPER-ADMIN', 'ADMIN'])) {
            return false;
        }

        return $this->canAccessWithinScope($user, $formAnswer);
    }

    public function tolak(User $user, FormAnswer $formAnswer): bool
    {
        if (! $user->hasAnyRole(['SUPER-ADMIN', 'ADMIN'])) {
            return false;
        }

        return $this->canAccessWithinScope($user, $formAnswer);
    }

    public function viewMedia(User $user, FormAnswer $formAnswer): bool
    {
        return $this->view($user, $formAnswer);
    }

    public function downloadMedia(User $user, FormAnswer $formAnswer): bool
    {
        return $this->view($user, $formAnswer);
    }

    private function canAccessWithinScope(User $user, object $target): bool
    {
        try {
            return ScopeUser::canAccess($user, $target);
        } catch (Throwable) {
            if ($user->hasAnyRole(['SUPER-ADMIN', 'ADMIN'])) {
                return true;
            }

            $createdBy = $target->created_by ?? null;

            return $createdBy !== null && (int) $createdBy === (int) $user->id;
        }
    }
}
