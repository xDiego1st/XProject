<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Platform\Iam\FeatureFlagMiddleware as PlatformFeatureFlagMiddleware;

class FeatureFlagMiddleware extends PlatformFeatureFlagMiddleware {}
