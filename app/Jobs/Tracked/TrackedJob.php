<?php

declare(strict_types=1);

namespace App\Jobs\Tracked;

/**
 * Backward-compatible proxy for \App\Platform\TaskQueue\TrackedJob.
 */
abstract class TrackedJob extends \App\Platform\TaskQueue\TrackedJob {}
