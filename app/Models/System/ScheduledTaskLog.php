<?php

declare(strict_types=1);

namespace App\Models\System;

use App\Models\ScheduledTaskLog as BaseScheduledTaskLog;

/**
 * Namespace compatibility alias for App\Models\ScheduledTaskLog.
 */
class ScheduledTaskLog extends BaseScheduledTaskLog
{
    protected $table = 'scheduled_task_logs';
}
