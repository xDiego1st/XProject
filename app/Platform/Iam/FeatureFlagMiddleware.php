<?php

declare(strict_types=1);

namespace App\Platform\Iam;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * FR-IAM-008: Runtime Feature Flag & 2-Tier Extension Gate Middleware (feature:<key>).
 */
class FeatureFlagMiddleware
{
    public function __construct(
        protected FeatureFlagService $featureFlags
    ) {}

    public function handle(Request $request, Closure $next, string $flagKey): Response
    {
        if (! $this->featureFlags->isEnabled($flagKey, $request->user())) {
            abort(403, "Fitur [{$flagKey}] sedang dinonaktifkan.");
        }

        return $next($request);
    }
}
