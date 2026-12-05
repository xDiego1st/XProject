<?php

declare(strict_types=1);

namespace App\Services\System;

use App\Platform\System\MaintenanceService as PlatformMaintenanceService;

/**
 * Compatibility proxy delegating to App\Platform\System\MaintenanceService.
 */
class MaintenanceService extends PlatformMaintenanceService {}
