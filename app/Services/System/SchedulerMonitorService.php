<?php

declare(strict_types=1);

namespace App\Services\System;

use App\Platform\System\SchedulerAllowlistService;

/**
 * Compatibility proxy delegating to App\Platform\System\SchedulerAllowlistService.
 */
class SchedulerMonitorService extends SchedulerAllowlistService
{
    /**
     * Strictly resolves by allowlist SHA-256 ID; raw Artisan strings are rejected.
     *
     * @return array<string, mixed>
     */
    public function runTaskManually(string $taskId): array
    {
        return $this->runTaskByAllowlistId($taskId);
    }
}
