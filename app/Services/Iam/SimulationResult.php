<?php

namespace App\Services\Iam;

use App\Models\User;

class SimulationResult
{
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
