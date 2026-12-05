<?php

declare(strict_types=1);

namespace App\Jobs\CloudStorage;

use App\Jobs\Tracked\UploadBackupToCloudJob as TrackedUploadBackupToCloudJob;

/**
 * Backward-compatible thin shim delegating to canonical App\Jobs\Tracked\UploadBackupToCloudJob.
 */
class UploadBackupToCloudJob extends TrackedUploadBackupToCloudJob
{
    public function __construct(
        string|int $uploadId,
        int|string $backupId = 0,
        int|string $connectionId = 0,
        string $token = '',
        array $meta = []
    ) {
        parent::__construct(
            uploadId: $uploadId,
            backupId: $backupId,
            connectionId: $connectionId,
            token: $token,
            meta: $meta,
        );
    }
}
