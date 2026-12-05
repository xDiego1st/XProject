<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Platform\TaskQueue\SchedulerTaskRecoveryService;
use Illuminate\Console\Command;

class ReconcileSchedulerTasksCommand extends Command
{
    protected $signature = 'scheduler-tasks:reconcile';

    protected $description = 'Deteksi tugas Scheduler Task V.1.0 yang macet/timeout dan jalankan pemulihan atau auto-retry.';

    public function handle(SchedulerTaskRecoveryService $recoveryService): int
    {
        $result = $recoveryService->reconcile();
        $reconciled = (int) ($result['reconciled'] ?? 0);
        $migrated = (int) ($result['migrated'] ?? 0);

        if ($migrated > 0 || $reconciled > 0) {
            $this->info("Reconcile selesai: {$reconciled} tugas dipulihkan, {$migrated} antrean warisan dimigrasikan.");
        }

        return self::SUCCESS;
    }
}
