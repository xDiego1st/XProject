<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Platform\Auth\AuthSettings;
use Closure;
use Illuminate\Auth\Middleware\EnsureEmailIsVerified;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Dynamic Email Verification Middleware.
 *
 * Enforces Laravel's EnsureEmailIsVerified when `email_verification_required` is enabled
 * via IAM settings / platform config, while allowing unverified accounts when disabled.
 */
class EnsureEmailIsVerifiedIfRequired
{
    public function handle(Request $request, Closure $next, ?string $redirectToRoute = null): Response
    {
        if (! AuthSettings::isEmailVerificationRequired()) {
            return $next($request);
        }

        return app(EnsureEmailIsVerified::class)->handle($request, $next, $redirectToRoute);
    }
}
