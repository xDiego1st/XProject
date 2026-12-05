<?php

declare(strict_types=1);

namespace App\Extensions\Workflow\Events;

use App\Extensions\Workflow\Models\WorkflowState;
use App\Extensions\Workflow\Models\WorkflowStatus;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class WorkflowTransitioned
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly WorkflowState $state,
        public readonly ?WorkflowStatus $fromStatus,
        public readonly WorkflowStatus $toStatus,
        public readonly ?User $actor = null,
        public readonly ?string $note = null,
    ) {}
}
