<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Platform\Auth\EnsureUserProfileIsComplete as PlatformEnsureUserProfileIsComplete;

class EnsureUserProfileIsComplete extends PlatformEnsureUserProfileIsComplete {}
