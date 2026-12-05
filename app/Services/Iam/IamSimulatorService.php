<?php

declare(strict_types=1);

namespace App\Services\Iam;

use App\Models\User;
use App\Platform\Iam\IamSimulatorService as PlatformIamSimulatorService;

/**
 * Backward-compatible proxy delegating to App\Platform\Iam\IamSimulatorService.
 */
class IamSimulatorService
{
    public function __construct(
        protected ?PlatformIamSimulatorService $simulator = null
    ) {
        $this->simulator ??= app(PlatformIamSimulatorService::class);
    }

    public function simulate(User $user, string $permissionName): SimulationResult
    {
        return $this->simulator->simulate($user, $permissionName);
    }

    public function simulateBulk(User $user, array $permissions): array
    {
        return $this->simulator->simulateBulk($user, $permissions);
    }

    public function explain(User $user, string $permissionName): array
    {
        return $this->simulator->explain($user, $permissionName);
    }
}
