<?php

declare(strict_types=1);

namespace App\Platform\Settings\Resolvers;

use App\Models\User;
use App\Platform\Contracts\SidebarCounterResolverContract;
use Illuminate\Contracts\Auth\Authenticatable;

class UserCounterResolver implements SidebarCounterResolverContract
{
    /**
     * @param  array<string, mixed>  $context
     */
    public function resolve(?Authenticatable $user = null, array $context = []): int
    {
        $query = User::query();

        $roleFilter = $context['role'] ?? ($context['filters']['role'] ?? null);
        if (is_string($roleFilter) && $roleFilter !== '' && $roleFilter !== 'all') {
            $query->whereHas('roles', static fn ($q) => $q->where('name', $roleFilter));
        }

        if ($user instanceof User && ! $user->hasRole('SUPER-ADMIN')) {
            $actorLevel = (int) ($user->roles->max('level') ?? 0);
            $userRoleNames = $user->getRoleNames()->toArray();

            $query->whereHas('roles', static function ($q) use ($actorLevel, $userRoleNames): void {
                $q->where('level', '<', $actorLevel);
                if (! empty($userRoleNames)) {
                    $q->whereNotIn('name', $userRoleNames);
                }
            });
        }

        return (int) $query->count('users.id');
    }
}
