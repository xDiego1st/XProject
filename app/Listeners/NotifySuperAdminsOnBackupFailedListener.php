<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Platform\TaskQueue\AnomalyAlertService;
use Illuminate\Support\Facades\Log;
use Spatie\Backup\Events\BackupHasFailed;
use Throwable;

class NotifySuperAdminsOnBackupFailedListener
{
    public function __construct(
        protected AnomalyAlertService $anomalyAlert
    ) {}

    public function handle(BackupHasFailed $event): void
    {
        $diskName = $event->diskName ?: 'default';
        $backupName = $event->backupName ?: (string) config('backup.backup.name', 'backups');
        $errorMessage = $event->exception?->getMessage() ?: 'Unknown backup failure';

        try {
            $this->anomalyAlert->alertSuperAdmins(
                fingerprint: "spatie_backup_failed:{$backupName}:{$diskName}",
                title: "Backup Terjadwal Gagal ({$backupName})",
                message: "Proses Spatie Backup pada disk [{$diskName}] gagal: {$errorMessage}",
                context: [
                    'backup_name' => $backupName,
                    'disk_name' => $diskName,
                    'exception' => $event->exception ? $event->exception::class : 'Unknown',
                    'error' => $errorMessage,
                ],
                cooldownSeconds: AnomalyAlertService::DEFAULT_COOLDOWN_SECONDS,
                category: 'backup_failure',
                actionUrl: '/system/backup-center',
            );
        } catch (Throwable $e) {
            Log::warning('NotifySuperAdminsOnBackupFailedListener failed to dispatch anomaly alert.', [
                'backup_name' => $backupName,
                'disk_name' => $diskName,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
