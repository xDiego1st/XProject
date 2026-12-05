<?php

declare(strict_types=1);

namespace App\Platform\Iam\Dto;

use App\Models\User;

class SimulationResult
{
    /**
     * @param  array<int, TraceStep>  $trace
     */
    public function __construct(
        public User $user,
        public string $permission,
        public bool $granted,
        public bool $denied,
        public string $reason,
        public array $trace,
        public EffectivePermissionResult $effectivePermissions,
    ) {}
}
