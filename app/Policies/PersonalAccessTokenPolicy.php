<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Platform\Iam\FeatureFlagService;
use Illuminate\Auth\Access\HandlesAuthorization;
use Laravel\Sanctum\PersonalAccessToken;

class PersonalAccessTokenPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        if (! $this->isModuleEnabled($user)) {
            return false;
        }

        return $this->canManageAll($user)
            || $user->can('access-keys.view')
            || $user->hasRole('ADMIN');
    }

    public function view(User $user, PersonalAccessToken $token): bool
    {
        if (! $this->isModuleEnabled($user)) {
            return false;
        }

        return $this->canManageAll($user) || $this->isOwner($user, $token);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, PersonalAccessToken $token): bool
    {
        if (! $this->isModuleEnabled($user)) {
            return false;
        }

        return $this->canManageAll($user) || $this->isOwner($user, $token);
    }

    public function delete(User $user, PersonalAccessToken $token): bool
    {
        if (! $this->isModuleEnabled($user)) {
            return false;
        }

        return $this->canManageAll($user) || $this->isOwner($user, $token);
    }

    public function restore(User $user, PersonalAccessToken $token): bool
    {
        return $this->delete($user, $token);
    }

    public function forceDelete(User $user, PersonalAccessToken $token): bool
    {
        return $this->delete($user, $token);
    }

    public function canManageAll(User $user): bool
    {
        return $this->isSuperAdmin($user) || $user->can('access-keys.manage');
    }

    protected function isOwner(User $user, PersonalAccessToken $token): bool
    {
        return (int) $token->tokenable_id === (int) $user->id
            && (string) $token->tokenable_type === $user->getMorphClass();
    }

    protected function isModuleEnabled(User $user): bool
    {
        if (! (bool) config('platform.extensions.api_access_keys.enabled', true)) {
            return false;
        }

        return app(FeatureFlagService::class)->isEnabled('module.api_access_keys', $user);
    }

    protected function isSuperAdmin(User $user): bool
    {
        return $user->hasRole('SUPER-ADMIN')
            || $user->highestRoleLevel() >= (int) config('platform.role_scale.SUPER-ADMIN', 100);
    }
}
