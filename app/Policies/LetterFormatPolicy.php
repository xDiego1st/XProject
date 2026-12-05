<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\LetterFormat;
use App\Models\User;
use App\Platform\Iam\FeatureFlagService;
use Illuminate\Auth\Access\HandlesAuthorization;

class LetterFormatPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        if (! $this->isModuleEnabled($user)) {
            return false;
        }

        return $this->isSuperAdmin($user)
            || $user->can('letter-formats.view')
            || $user->can('letter-formats.manage');
    }

    public function view(User $user, ?LetterFormat $letterFormat = null): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->canManage($user);
    }

    public function update(User $user, ?LetterFormat $letterFormat = null): bool
    {
        return $this->canManage($user);
    }

    public function delete(User $user, ?LetterFormat $letterFormat = null): bool
    {
        return $this->canManage($user);
    }

    public function restore(User $user, ?LetterFormat $letterFormat = null): bool
    {
        return $this->canManage($user);
    }

    public function forceDelete(User $user, ?LetterFormat $letterFormat = null): bool
    {
        return $this->canManage($user);
    }

    private function isModuleEnabled(User $user): bool
    {
        if (! (bool) config('platform.extensions.document_numbering.enabled', true)) {
            return false;
        }

        return app(FeatureFlagService::class)->isEnabled('module.document_numbering', $user);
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
            || $user->can('letter-formats.manage');
    }
}
