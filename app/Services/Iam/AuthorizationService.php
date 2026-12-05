<?php

declare(strict_types=1);

namespace App\Services\Iam;

use App\Models\User;
use App\Platform\Iam\IamCacheManager;
use App\Platform\Iam\UnifiedAuthorizationService;

/**
 * Backward-compatible proxy delegating to App\Platform\Iam\UnifiedAuthorizationService.
 */
class AuthorizationService
{
    public function __construct(
        protected ?UnifiedAuthorizationService $unified = null
    ) {
        $this->unified ??= app(UnifiedAuthorizationService::class);
    }

    public function hasPermission(User $user, string $permission): bool
    {
        return $this->unified->hasPermission($user, $permission);
    }

    public function hasAnyPermission(User $user, array $permissions): bool
    {
        return $this->unified->hasAnyPermission($user, $permissions);
    }

    public function hasAllPermissions(User $user, array $permissions): bool
    {
        return $this->unified->hasAllPermissions($user, $permissions);
    }

    public function getEffectivePermissions(User $user): array
    {
        return $this->unified->getEffectivePermissions($user);
    }

    public function explain(User $user, string $permission): array
    {
        return $this->unified->explain($user, $permission);
    }

    public function getPermissionSources(User $user, string $permission): array
    {
        return $this->unified->getPermissionSources($user, $permission);
    }

    public function invalidateCache(User $user): void
    {
        $this->unified->invalidateCache($user);
    }

    public function invalidateAllCache(): void
    {
        $this->unified->invalidateAllCache();
    }

    public static function flushUserCache(User $user): void
    {
        IamCacheManager::invalidateUser($user);
    }

    public static function flushAllCache(): void
    {
        IamCacheManager::invalidateAll();
    }
}
