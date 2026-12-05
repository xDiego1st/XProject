<?php

declare(strict_types=1);

namespace App\Services\System;

use App\Platform\System\SystemHealthService as PlatformSystemHealthService;

/**
 * Compatibility proxy delegating to App\Platform\System\SystemHealthService.
 */
class SystemHealthService extends PlatformSystemHealthService {}
