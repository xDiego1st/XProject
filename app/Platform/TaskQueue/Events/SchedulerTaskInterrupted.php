<?php

declare(strict_types=1);

namespace App\Platform\TaskQueue\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class SchedulerTaskInterrupted
{
    use Dispatchable;
    use SerializesModels;

    /**
     * @param  array<string, mixed>  $meta
     */
    public function __construct(
        public readonly string $token,
        public readonly string $status,
        public readonly string $reason,
        public readonly array $meta = [],
    ) {}
}
