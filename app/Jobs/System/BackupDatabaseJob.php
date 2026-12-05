<?php

namespace App\Jobs\System;

use App\Models\Backup;
use App\Services\System\BackupService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class BackupDatabaseJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;

    public $backoff = 60;

    public $timeout = 7200;

    public function __construct(
        public Backup $backup
    ) {
        $this->onQueue('backups');
    }

    public function handle(BackupService $service): void
    {
        $service->executeDatabaseBackup($this->backup);
    }
}
