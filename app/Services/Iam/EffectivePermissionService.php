<?php

declare(strict_types=1);

namespace App\Services\Iam;

use App\Models\User;
use App\Platform\Iam\IamCacheManager;
use App\Platform\Iam\UnifiedAuthorizationService;

/**
 * Backward-compatible proxy delegating to App\Platform\Iam\UnifiedAuthorizationService.
 * Uses versioned cache keys (ZERO Cache::tags).
 */
class EffectivePermissionService
{
    public function __construct(
        protected ?UnifiedAuthorizationService $unified = null
    ) {
        $this->unified ??= app(UnifiedAuthorizationService::class);
    }

    public function calculate(User $user): EffectivePermissionResult
    {
        return $this->unified->calculateEffectiveResult($user);
    }

    public function invalidateCache(User $user): void
    {
        IamCacheManager::invalidateUser($user);
    }

    public function invalidateAllCache(): void
    {
        IamCacheManager::invalidateAll();
    }
}
