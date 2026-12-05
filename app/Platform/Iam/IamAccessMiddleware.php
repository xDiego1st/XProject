<?php

declare(strict_types=1);

namespace App\Platform\Iam;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IamAccessMiddleware
{
    public function __construct(
        protected UnifiedAuthorizationService $authService
    ) {}

    public function handle(Request $request, Closure $next, ?string $permission = null): Response
    {
        $user = $request->user();

        if (! $user) {
            abort(401, 'Unauthorized');
        }

        if ($user->hasRole('SUPER-ADMIN') || $user->highestRoleLevel() >= (int) config('platform.role_scale.SUPER-ADMIN', 100)) {
            return $next($request);
        }

        $requiredPermission = $permission ?: 'iam.view';

        if (! $this->authService->hasPermission($user, $requiredPermission)) {
            abort(403, "Anda tidak memiliki izin untuk mengakses resource ini ({$requiredPermission}).");
        }

        return $next($request);
    }
}
