<?php

declare(strict_types=1);

namespace App\Services\System;

use App\Platform\System\Database\DatabaseMonitorService as PlatformDatabaseMonitorService;

/**
 * Backward-compatible proxy delegating to App\Platform\System\Database\DatabaseMonitorService.
 */
class DatabaseMonitorService extends PlatformDatabaseMonitorService {}
