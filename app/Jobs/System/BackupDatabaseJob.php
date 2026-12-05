<?php

declare(strict_types=1);

namespace App\Jobs\System;

use App\Models\Backup;
use App\Services\System\BackupService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class BackupDatabaseJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 7200;

    /**
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [60, 180, 300];
    }

    public function __construct(
        public Backup $backup
    ) {
        $this->onQueue('backups');
    }

    public function handle(BackupService $service): void
    {
        $fresh = $this->backup->fresh();
        if (! $fresh || $fresh->status === 'completed') {
            return;
        }

        $service->executeDatabaseBackup($fresh);
    }

    public function failed(Throwable $e): void
    {
        $fresh = $this->backup->fresh();
        if ($fresh && $fresh->status !== 'completed') {
            $fresh->update([
                'status' => 'failed',
                'completed_at' => now(),
                'error_message' => $e->getMessage(),
            ]);
        }

        Log::error('BackupDatabaseJob failed permanently.', [
            'backup_id' => $this->backup->id,
            'error' => $e->getMessage(),
        ]);
    }
}
