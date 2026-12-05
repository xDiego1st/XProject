<?php

declare(strict_types=1);

namespace App\Platform\Iam;

use App\Models\User;
use App\Platform\Iam\Dto\SimulationResult;

/**
 * Single-Engine Access Simulator (delegates 100% to UnifiedAuthorizationService::explain).
 */
class IamSimulatorService
{
    public function __construct(
        protected UnifiedAuthorizationService $authService
    ) {}

    public function simulate(User $user, string $permissionName): SimulationResult
    {
        $explanation = $this->authService->explain($user, $permissionName);
        $effective = $this->authService->calculateEffectiveResult($user);

        $isGranted = (bool) ($explanation['granted'] ?? false);
        $isDenied = ! $isGranted;

        return new SimulationResult(
            user: $user,
            permission: $permissionName,
            granted: $isGranted,
            denied: $isDenied,
            reason: (string) ($explanation['reason'] ?? ''),
            trace: $effective->trace,
            effectivePermissions: $effective,
        );
    }

    /**
     * @param  array<int, string>  $permissions
     * @return array<string, SimulationResult>
     */
    public function simulateBulk(User $user, array $permissions): array
    {
        return collect($permissions)
            ->mapWithKeys(fn (string $perm): array => [$perm => $this->simulate($user, $perm)])
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function explain(User $user, string $permissionName): array
    {
        return $this->authService->explain($user, $permissionName);
    }
}
