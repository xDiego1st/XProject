<?php

declare(strict_types=1);

namespace App\Policies;

use App\Extensions\OrganizationScope\Models\OrganizationUnit;
use App\Models\User;
use App\Platform\Iam\FeatureFlagService;
use Illuminate\Auth\Access\HandlesAuthorization;

class OrganizationUnitPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        if (! $this->isModuleEnabled($user)) {
            return false;
        }

        return $this->isSuperAdmin($user)
            || $user->can('organization_scope.view')
            || $user->can('organization_scope.manage');
    }

    public function view(User $user, ?OrganizationUnit $organizationUnit = null): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->canManage($user);
    }

    public function update(User $user, ?OrganizationUnit $organizationUnit = null): bool
    {
        return $this->canManage($user);
    }

    public function delete(User $user, ?OrganizationUnit $organizationUnit = null): bool
    {
        return $this->canManage($user);
    }

    public function restore(User $user, ?OrganizationUnit $organizationUnit = null): bool
    {
        return $this->canManage($user);
    }

    public function forceDelete(User $user, ?OrganizationUnit $organizationUnit = null): bool
    {
        return $this->canManage($user);
    }

    private function isModuleEnabled(User $user): bool
    {
        if (! (bool) config('platform.extensions.organization_scope.enabled', true)) {
            return false;
        }

        return app(FeatureFlagService::class)->isEnabled('module.organization_scope', $user);
    }

    private function isSuperAdmin(User $user): bool
    {
        return $user->hasRole('SUPER-ADMIN')
            || $user->highestRoleLevel() >= (int) config('platform.role_scale.SUPER-ADMIN', 100);
    }

    private function canManage(User $user): bool
    {
        if (! $this->isModuleEnabled($user)) {
            return false;
        }

        return $this->isSuperAdmin($user)
            || $user->can('organization_scope.manage');
    }
}
