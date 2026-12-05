<?php

declare(strict_types=1);

namespace App\Services\System;

use App\Platform\System\Backup\BackupService as PlatformBackupService;

/**
 * Backward-compatible proxy delegating to App\Platform\System\Backup\BackupService.
 */
class BackupService extends PlatformBackupService {}
