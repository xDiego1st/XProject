<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ServiceCatalog;
use App\Models\User;
use App\Platform\Iam\FeatureFlagService;
use Illuminate\Auth\Access\HandlesAuthorization;

class ServiceCatalogPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        if (! $this->isModuleEnabled($user)) {
            return false;
        }

        return $this->isSuperAdmin($user)
            || $user->can('services.view')
            || $user->can('services.manage');
    }

    public function view(User $user, ?ServiceCatalog $serviceCatalog = null): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->canManage($user);
    }

    public function update(User $user, ?ServiceCatalog $serviceCatalog = null): bool
    {
        return $this->canManage($user);
    }

    public function delete(User $user, ?ServiceCatalog $serviceCatalog = null): bool
    {
        return $this->canManage($user);
    }

    public function restore(User $user, ?ServiceCatalog $serviceCatalog = null): bool
    {
        return $this->canManage($user);
    }

    public function forceDelete(User $user, ?ServiceCatalog $serviceCatalog = null): bool
    {
        return $this->canManage($user);
    }

    private function isModuleEnabled(User $user): bool
    {
        return app(FeatureFlagService::class)->isEnabled('module.service_catalog', $user);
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
            || $user->can('services.manage');
    }
}
