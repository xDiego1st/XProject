<?php

declare(strict_types=1);

namespace App\Platform\Iam;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

/**
 * FR-IAM-005 / FR-IAM-007: Enforce iam_role_menu_permissions + UnifiedAuthorizationService
 * consistently across /system/* and admin routes, while never blocking SUPER-ADMIN or /dashboard for USER.
 */
class EnforceMenuRouteAccess
{
    /**
     * Routes that must never be blocked for authenticated users (including USER role).
     *
     * @var array<int, string>
     */
    private const EXEMPT_ROUTES = [
        'home',
        'admin.dashboard',
        'admin.profile.show',
        'admin.account.my-activity',
        'admin.profile.setup',
        'admin.profile.set',
        'notice.ack',
    ];

    public function __construct(
        protected UnifiedAuthorizationService $authService,
        protected FeatureFlagService $featureFlags
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        $routeName = $request->route()?->getName();
        if (! $routeName || in_array($routeName, self::EXEMPT_ROUTES, true)) {
            return $next($request);
        }

        $extensionFlag = MenuAccessRegistry::getExtensionFlagForRoute($routeName);
        if ($extensionFlag !== null && ! $this->featureFlags->isEnabled($extensionFlag, $user)) {
            abort(403, "Fitur [{$extensionFlag}] sedang dinonaktifkan.");
        }

        // SUPER-ADMIN bypass (level >= 100)
        if ($user->hasRole('SUPER-ADMIN') || $user->highestRoleLevel() >= (int) config('platform.role_scale.SUPER-ADMIN', 100)) {
            return $next($request);
        }

        // 1. Check iam_role_menu_permissions across user's roles
        $userRoles = $user->roles;
        if ($userRoles->isNotEmpty()) {
            $hasExplicitDecision = false;
            $hasMenuAccess = false;

            foreach ($userRoles as $role) {
                $decision = MenuAccessRegistry::checkRoleMenuAccess($role, $routeName);
                if ($decision !== null) {
                    $hasExplicitDecision = true;
                    if ($decision === true) {
                        $hasMenuAccess = true;
                        break;
                    }
                }
            }

            if ($hasExplicitDecision && ! $hasMenuAccess) {
                $roleName = $userRoles->first()?->name ?? 'Pengguna';
                abort(403, "Akses Ditolak: Peran [{$roleName}] tidak memiliki hak akses untuk membuka halaman ini.");
            }
        }

        // 2. Check iam_route_permissions if configured in database
        if (Schema::hasTable('iam_route_permissions')) {
            $routeRule = IamRoutePermission::query()
                ->where('route_name', $routeName)
                ->where('is_active', true)
                ->with(['permission:id,name', 'featureFlag:id,key'])
                ->first();

            if ($routeRule) {
                if ($routeRule->featureFlag && ! $this->featureFlags->isEnabled($routeRule->featureFlag->key, $user)) {
                    abort(403, "Fitur [{$routeRule->featureFlag->key}] sedang dinonaktifkan.");
                }

                if ($routeRule->permission && ! $this->authService->hasPermission($user, $routeRule->permission->name)) {
                    abort(403, "Anda tidak memiliki izin untuk mengakses rute ini ({$routeRule->permission->name}).");
                }
            }
        }

        // 3. Enforce route-level UnifiedAuthorizationService permissions for mapped admin routes
        $requiredPermissions = MenuAccessRegistry::getRequiredPermissionsForRoute($routeName);
        if ($requiredPermissions !== []) {
            $permissionsSeeded = Schema::hasTable('permissions')
                && Permission::query()->whereIn('name', $requiredPermissions)->exists();

            if ($permissionsSeeded) {
                if (! $this->authService->hasAnyPermission($user, $requiredPermissions)) {
                    abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk mengakses halaman ini.');
                }
            } elseif (! $user->hasRole('ADMIN')) {
                abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk mengakses halaman ini.');
            }
        }

        // 4. Protect /system/* routes from non-administrative roles (e.g., USER/MANAGER without menu.system_center)
        if (str_starts_with($request->path(), 'system/') || $request->path() === 'system') {
            $isKnownAdminAllowlisted = $requiredPermissions !== []
                || $routeName === 'admin.settings.index'
                || $routeName === 'admin.system.organization-units.index'
                || $routeName === 'admin.system.letter-formats.index'
                || $routeName === 'admin.system.visitor-device.index'
                || $routeName === 'admin.system.access-keys.index'
                || str_starts_with($routeName, 'admin.signature.')
                || str_starts_with($routeName, 'admin.forms.');

            if (! $isKnownAdminAllowlisted && ! $user->hasRole('ADMIN') && $user->highestRoleLevel() < (int) config('platform.role_scale.ADMIN', 80)) {
                if (! $this->authService->hasPermission($user, 'menu.system_center')) {
                    abort(403, 'Akses Ditolak: Halaman sistem hanya dapat diakses oleh administrator berizin.');
                }
            }
        }

        return $next($request);
    }
}
