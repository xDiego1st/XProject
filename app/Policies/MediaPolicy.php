<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Throwable;

class MediaPolicy
{
    use HandlesAuthorization;

    /**
     * Fail-closed media view authorization.
     */
    public function view(User $user, Media $media): bool
    {
        if ($user->hasRole('SUPER-ADMIN')) {
            return true;
        }

        if (! $user->can('media.view')) {
            return false;
        }

        return $this->authorizeAgainstOwner($user, $media, 'viewMedia', 'view');
    }

    /**
     * Fail-closed media download authorization.
     */
    public function download(User $user, Media $media): bool
    {
        if ($user->hasRole('SUPER-ADMIN')) {
            return true;
        }

        if (! $user->can('media.download')) {
            return false;
        }

        return $this->authorizeAgainstOwner($user, $media, 'downloadMedia', 'view');
    }

    private function authorizeAgainstOwner(
        User $user,
        Media $media,
        string $primaryAbility,
        string $fallbackAbility
    ): bool {
        $owner = $this->resolveOwnerModel($media);

        if ($owner instanceof Model) {
            try {
                $policy = Gate::getPolicyFor($owner);

                if ($policy !== null) {
                    if (method_exists($policy, $primaryAbility)) {
                        return Gate::forUser($user)->allows($primaryAbility, $owner);
                    }

                    if ($primaryAbility !== 'viewMedia' && method_exists($policy, 'viewMedia')) {
                        return Gate::forUser($user)->allows('viewMedia', $owner);
                    }

                    if (method_exists($policy, $fallbackAbility)) {
                        return Gate::forUser($user)->allows($fallbackAbility, $owner);
                    }
                }

                return $this->isDirectOwner($user, $media, $owner)
                    || $user->can('media.manage')
                    || $user->can('storage.center.view');
            } catch (Throwable) {
                return false;
            }
        }

        return $this->isDirectOwner($user, $media, null)
            || $user->can('media.manage')
            || $user->can('storage.center.view');
    }

    private function isDirectOwner(User $user, Media $media, ?Model $owner): bool
    {
        $uploadedBy = $media->getCustomProperty('uploaded_by');
        if ($uploadedBy !== null && (int) $uploadedBy === (int) $user->id) {
            return true;
        }

        if ($owner instanceof User) {
            return (int) $owner->id === (int) $user->id;
        }

        if ($owner instanceof Model) {
            foreach (['user_id', 'submitted_by', 'created_by'] as $ownerColumn) {
                $ownerUserId = $owner->getAttribute($ownerColumn);
                if ($ownerUserId !== null && (int) $ownerUserId === (int) $user->id) {
                    return true;
                }
            }
        }

        return false;
    }

    private function resolveOwnerModel(Media $media): ?Model
    {
        $type = $media->model_type ?? null;
        $id = $media->model_id ?? null;

        if (! is_string($type) || $type === '' || $id === null || $id === '') {
            return null;
        }

        if (! class_exists($type) || ! is_subclass_of($type, Model::class)) {
            return null;
        }

        try {
            $owner = $type::find($id);

            return $owner instanceof Model ? $owner : null;
        } catch (Throwable) {
            return null;
        }
    }
}
