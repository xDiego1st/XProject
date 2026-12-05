<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Platform\TaskQueue\AnomalyAlertService;
use Spatie\Backup\Events\BackupHasFailed;

class NotifySuperAdminsOnBackupFailedListener
{
    public function __construct(
        protected AnomalyAlertService $anomalyAlert
    ) {}

    public function handle(BackupHasFailed $event): void
    {
        $diskName = $event->diskName ?: 'default';
        $backupName = $event->backupName ?: (string) config('backup.backup.name', 'backups');
        $errorMessage = $event->exception->getMessage();

        $this->anomalyAlert->alertSuperAdmins(
            fingerprint: "spatie_backup_failed:{$backupName}:{$diskName}",
            title: "Backup Terjadwal Gagal ({$backupName})",
            message: "Proses Spatie Backup pada disk [{$diskName}] gagal: {$errorMessage}",
            context: [
                'backup_name' => $backupName,
                'disk_name' => $diskName,
                'exception' => $event->exception::class,
                'error' => $errorMessage,
            ],
            cooldownSeconds: AnomalyAlertService::DEFAULT_COOLDOWN_SECONDS,
            category: 'backup_failure',
            actionUrl: '/system/backup-center',
        );
    }
}
