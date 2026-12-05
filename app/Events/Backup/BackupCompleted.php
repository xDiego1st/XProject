<?php

namespace App\Events\Backup;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class BackupCompleted
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $backupLogId;

    /**
     * Create a new event instance.
     */
    public function __construct(int $backupLogId)
    {
        $this->backupLogId = $backupLogId;
    }
}
