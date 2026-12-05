<?php

namespace App\Services\Iam;

use Carbon\Carbon;

class EffectivePermissionResult
{
    public function __construct(
        public int|string $userId,
        public array $permissions,
        public array $deniedPermissions,
        public array $scopes,
        public array $disabledFeatures,
        public array $trace,
        public Carbon $calculatedAt,
    ) {}
}
