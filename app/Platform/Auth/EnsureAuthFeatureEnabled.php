<?php

declare(strict_types=1);

namespace App\Platform\Auth;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAuthFeatureEnabled
{
    public function __construct(
        protected AuthFeatureService $featureService
    ) {}

    public function handle(Request $request, Closure $next, string $feature): Response
    {
        $enabled = match ($feature) {
            'registration' => $this->featureService->isRegistrationEnabled(),
            'email_verification' => $this->featureService->isEmailVerificationRequired(),
            default => false,
        };

        abort_unless($enabled, 404);

        return $next($request);
    }
}
