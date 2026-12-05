<?php

declare(strict_types=1);

namespace App\Platform\Iam\Dto;

use Carbon\Carbon;

class EffectivePermissionResult
{
    /**
     * @param  array<int, string>  $permissions
     * @param  array<int, string>  $deniedPermissions
     * @param  array<int, mixed>  $scopes
     * @param  array<int, string>  $disabledFeatures
     * @param  array<int, TraceStep>  $trace
     */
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
