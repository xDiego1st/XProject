<?php

declare(strict_types=1);

namespace App\Platform\Iam;

use App\Models\User;
use App\Platform\Iam\Dto\EffectivePermissionResult;
use App\Platform\Iam\Dto\TraceStep;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission as SpatiePermission;

/**
 * Single-Engine IAM Authorization Engine (FR-IAM-003, FR-IAM-004).
 *
 * Deterministic 6-step precedence:
 * 1. SUPER-ADMIN (role 'SUPER-ADMIN' or highestRoleLevel >= 100) -> ALLOW
 * 2. Active iam_user_overrides with effect = 'deny' -> DENY (plus signature.* TTD role guard)
 * 3. Active iam_user_overrides with effect = 'allow' -> ALLOW (unless Tier-1 extension disabled)
 * 4. Role permissions (Spatie model_has_roles / role_has_permissions)
 * 5. Module / Feature Flag check (FeatureFlagService) -> DENY if disabled
 * 6. Default -> DENY
 */
class UnifiedAuthorizationService
{
    public const GLOBAL_VERSION_KEY = IamCacheManager::GLOBAL_VERSION_KEY;

    public function __construct(
        protected FeatureFlagService $featureFlags
    ) {}

    public function hasPermission(User $user, string $permission): bool
    {
        // Step 1: SUPER-ADMIN bypass
        if ($this->isSuperAdmin($user)) {
            return true;
        }

        // Fast signature policy check
        if (! $this->passesSignaturePolicy($user, $permission)) {
            return false;
        }

        $effective = $this->getEffectivePermissions($user);

        return in_array($permission, $effective, true);
    }

    /**
     * @param  array<int, string>  $permissions
     */
    public function hasAnyPermission(User $user, array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if ($this->hasPermission($user, $permission)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, string>  $permissions
     */
    public function hasAllPermissions(User $user, array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if (! $this->hasPermission($user, $permission)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Versioned cache lookup of all effective permission names for a user (ZERO Cache::tags).
     * Automatically caps cache TTL to the earliest active override expiry so timed overrides expire naturally.
     *
     * @return array<int, string>
     */
    public function getEffectivePermissions(User $user): array
    {
        $cacheKey = IamCacheManager::userEffectiveKey($user->id);
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        [$permissions, $ttl] = $this->resolveEffectivePermissionsWithTtl($user);
        Cache::put($cacheKey, $permissions, $ttl);

        return $permissions;
    }

    /**
     * Full single-engine evaluation explanation (used by IamSimulatorService & Gate parity verification).
     *
     * @return array<string, mixed>
     */
    public function explain(User $user, string $permission): array
    {
        $isSuperAdmin = $this->isSuperAdmin($user);
        $roles = $user->roles()->with('permissions')->get();
        $overrides = $this->loadActiveOverrides($user);
        $matchingOverride = $overrides->first(static fn ($ov): bool => $ov->permission?->name === $permission);

        $hasDenyOverride = $matchingOverride?->effect === 'deny';
        $hasAllowOverride = $matchingOverride?->effect === 'allow';
        $ttdAllowed = $this->passesSignaturePolicy($user, $permission);
        $blockingFlag = $this->featureFlags->getBlockingFlagForPermission($permission, $user);
        $tier1Blocked = $this->featureFlags->isExtensionDisabledInConfig($permission);

        $roleGrantNames = [];
        $roleBreakdown = [];

        foreach ($roles as $role) {
            $hasGlobalGrant = $role->permissions->contains('name', $permission);
            if ($hasGlobalGrant) {
                $roleGrantNames[] = $role->name;
            }

            $roleEffective = ! $hasDenyOverride
                && $ttdAllowed
                && ! $tier1Blocked
                && ($hasAllowOverride || ($hasGlobalGrant && $blockingFlag === null));

            $roleBreakdown[] = [
                'role_id' => $role->id,
                'role_name' => $role->name,
                'has_global_grant' => $hasGlobalGrant,
                'has_allow_override' => $hasAllowOverride,
                'has_deny_override' => $hasDenyOverride,
                'override_reason' => $matchingOverride?->reason,
                'override_created_by' => $matchingOverride?->grantedBy?->name,
                'role_result' => $roleEffective ? 'ALLOW' : 'DENY',
            ];
        }

        $hasRoleGrant = $roleGrantNames !== [];

        // Evaluate strict 6-step precedence
        $granted = false;
        $winningStep = 6;
        $winningLayer = 'default_deny';
        $reason = "DENIED — permission '{$permission}' is not granted by any active role or allow override.";

        if ($isSuperAdmin) {
            $granted = true;
            $winningStep = 1;
            $winningLayer = 'super_admin';
            $reason = 'ALLOWED via SUPER-ADMIN (Step 1 bypass).';
        } elseif ($hasDenyOverride) {
            $granted = false;
            $winningStep = 2;
            $winningLayer = 'deny_override';
            $expiry = $matchingOverride?->expires_at?->format('d M Y H:i') ?? 'Never';
            $reason = "DENIED via active deny override. Reason: \"{$matchingOverride?->reason}\". Expires: {$expiry}.";
        } elseif (! $ttdAllowed) {
            $granted = false;
            $winningStep = 2;
            $winningLayer = 'signature_policy';
            $reason = 'DENIED via signature policy (role is not permitted for signature.* permissions).';
        } elseif ($tier1Blocked) {
            $granted = false;
            $winningStep = 5;
            $winningLayer = 'feature_flag';
            $reason = "DENIED — owning extension is disabled in config/platform.php (blocking flag: {$blockingFlag}).";
        } elseif ($hasAllowOverride) {
            $granted = true;
            $winningStep = 3;
            $winningLayer = 'allow_override';
            $reason = "ALLOWED via active allow override. Reason: \"{$matchingOverride?->reason}\".";
        } elseif ($hasRoleGrant) {
            if ($blockingFlag !== null) {
                $granted = false;
                $winningStep = 5;
                $winningLayer = 'feature_flag';
                $reason = "DENIED via disabled feature flag '{$blockingFlag}'.";
            } else {
                $granted = true;
                $winningStep = 4;
                $winningLayer = 'role_permission';
                $reason = 'ALLOWED via role(s): '.implode(', ', $roleGrantNames).'.';
            }
        }

        $steps = [
            [
                'step' => 1,
                'layer' => 'super_admin',
                'label' => 'SUPER-ADMIN Bypass (level >= 100)',
                'status' => $isSuperAdmin ? 'MATCH' : 'PASS',
                'detail' => $isSuperAdmin ? 'User holds SUPER-ADMIN authority.' : 'User is not SUPER-ADMIN.',
            ],
            [
                'step' => 2,
                'layer' => 'deny_override',
                'label' => 'Active User Deny Override',
                'status' => $isSuperAdmin ? 'SKIPPED' : ($hasDenyOverride || ! $ttdAllowed ? 'BLOCKED' : 'PASS'),
                'detail' => $hasDenyOverride
                    ? "Deny override active: {$matchingOverride?->reason}"
                    : (! $ttdAllowed ? 'Blocked by signature role restriction.' : 'No active deny override.'),
            ],
            [
                'step' => 3,
                'layer' => 'allow_override',
                'label' => 'Active User Allow Override',
                'status' => ($isSuperAdmin || $hasDenyOverride || ! $ttdAllowed)
                    ? 'SKIPPED'
                    : ($hasAllowOverride ? 'MATCH' : 'PASS'),
                'detail' => $hasAllowOverride
                    ? "Allow override active: {$matchingOverride?->reason}"
                    : 'No active allow override.',
            ],
            [
                'step' => 4,
                'layer' => 'role_permission',
                'label' => 'Role Permissions (Spatie RBAC)',
                'status' => ($isSuperAdmin || $hasDenyOverride || ! $ttdAllowed || $hasAllowOverride)
                    ? 'SKIPPED'
                    : ($hasRoleGrant ? 'MATCH' : 'PASS'),
                'detail' => $hasRoleGrant
                    ? 'Granted by role(s): '.implode(', ', $roleGrantNames)
                    : 'Not granted by assigned role(s).',
            ],
            [
                'step' => 5,
                'layer' => 'feature_flag',
                'label' => 'Module / Feature Flag Gate',
                'status' => ($isSuperAdmin || $hasDenyOverride || ! $ttdAllowed)
                    ? 'SKIPPED'
                    : ($blockingFlag !== null ? 'BLOCKED' : 'PASS'),
                'detail' => $blockingFlag !== null
                    ? "Blocked by disabled feature flag '{$blockingFlag}'."
                    : 'All associated feature flags are enabled.',
            ],
            [
                'step' => 6,
                'layer' => 'default_deny',
                'label' => 'Default Fail-Closed Policy',
                'status' => $granted ? 'SKIPPED' : ($winningStep === 6 ? 'BLOCKED' : 'PASS'),
                'detail' => $granted ? 'Permission granted prior to Step 6.' : 'Default DENY applied.',
            ],
        ];

        $userOverrideSummary = $matchingOverride ? [
            'effect' => $matchingOverride->effect,
            'reason' => $matchingOverride->reason,
            'granted_by' => $matchingOverride->grantedBy?->name,
            'expires_at' => $matchingOverride->expires_at?->toIso8601String(),
        ] : null;

        return [
            'is_super_admin' => $isSuperAdmin,
            'is_ttd_blocked' => ! $ttdAllowed,
            'effective_result' => $granted ? 'ALLOW' : 'DENY',
            'granted' => $granted,
            'winning_step' => $winningStep,
            'winning_layer' => $winningLayer,
            'reason' => $reason,
            'blocking_feature_flag' => $blockingFlag,
            'user_override' => $userOverrideSummary,
            'role_breakdown' => $roleBreakdown,
            'steps' => $steps,
            'trace' => $steps,
        ];
    }

    /**
     * Backward-compatible source inspection helper for IamSimulator & User Access Detail.
     *
     * @return array<string, mixed>
     */
    public function getPermissionSources(User $user, string $permission): array
    {
        return $this->explain($user, $permission);
    }

    /**
     * Backward-compatible EffectivePermissionResult builder (without Cache::tags).
     */
    public function calculateEffectiveResult(User $user): EffectivePermissionResult
    {
        $effective = $this->getEffectivePermissions($user);
        $overrides = $this->loadActiveOverrides($user);
        $denyNames = $overrides
            ->where('effect', 'deny')
            ->pluck('permission.name')
            ->filter()
            ->values()
            ->all();

        $disabledFeatures = $this->featureFlags->getDisabledFlagsForUser($user);

        $scopes = [];
        if (Schema::hasTable('iam_user_scopes')) {
            $scopes = IamUserScope::where('user_id', $user->id)
                ->active()
                ->get()
                ->groupBy('scope_type')
                ->map(static fn ($items): array => $items->pluck('scope_value')->toArray())
                ->toArray();
        }

        $trace = [
            new TraceStep('super_admin', 'Evaluated SUPER-ADMIN bypass', $this->isSuperAdmin($user)),
            new TraceStep('deny_override', 'Evaluated active deny overrides', $denyNames),
            new TraceStep('allow_override', 'Evaluated active allow overrides', $overrides->where('effect', 'allow')->pluck('permission.name')->filter()->values()->all()),
            new TraceStep('role_permission', 'Evaluated role permissions', $user->roles()->with('permissions')->get()->flatMap(static fn ($r) => $r->permissions->pluck('name'))->unique()->values()->all()),
            new TraceStep('feature_flag', 'Applied FeatureFlagService filter', $disabledFeatures),
            new TraceStep('effective', 'Final effective permissions', $effective),
        ];

        return new EffectivePermissionResult(
            userId: $user->id,
            permissions: $effective,
            deniedPermissions: $denyNames,
            scopes: $scopes,
            disabledFeatures: $disabledFeatures,
            trace: $trace,
            calculatedAt: now(),
        );
    }

    public function invalidateCache(User $user): void
    {
        IamCacheManager::invalidateUser($user);
    }

    public function invalidateAllCache(): void
    {
        IamCacheManager::invalidateAll();
    }

    protected function isSuperAdmin(User $user): bool
    {
        return $user->hasRole('SUPER-ADMIN') || $user->highestRoleLevel() >= (int) config('platform.role_scale.SUPER-ADMIN', 100);
    }

    protected function passesSignaturePolicy(User $user, string $permission): bool
    {
        if (! str_starts_with($permission, 'signature.')) {
            return true;
        }

        if ($this->isSuperAdmin($user)) {
            return true;
        }

        $allowedRoles = Schema::hasTable('iam_settings')
            ? IamSetting::get('ttd.allowed_roles', ['SUPER-ADMIN', 'ADMIN'])
            : ['SUPER-ADMIN', 'ADMIN'];

        if (is_string($allowedRoles)) {
            $allowedRoles = json_decode($allowedRoles, true) ?: [$allowedRoles];
        }

        if (! is_array($allowedRoles)) {
            return false;
        }

        $allowedRoles = array_values(array_unique(array_map(
            static fn ($r): string => strtoupper((string) $r) === 'ADMINISTRATOR' ? 'ADMIN' : (string) $r,
            $allowedRoles
        )));

        return $user->hasAnyRole($allowedRoles);
    }

    /**
     * @return array<int, string>
     */
    protected function resolveEffectivePermissions(User $user): array
    {
        [$permissions] = $this->resolveEffectivePermissionsWithTtl($user);

        return $permissions;
    }

    /**
     * @return array{0: array<int, string>, 1: int}
     */
    protected function resolveEffectivePermissionsWithTtl(User $user): array
    {
        if ($this->isSuperAdmin($user)) {
            $all = Schema::hasTable('permissions')
                ? SpatiePermission::pluck('name')->all()
                : [];

            return [$all, 3600];
        }

        $roles = $user->roles()->with('permissions')->get();
        $overrides = $this->loadActiveOverrides($user);

        $ttl = 3600;
        $now = now();
        foreach ($overrides as $override) {
            if ($override->expires_at !== null) {
                $secondsRemaining = (int) $now->diffInSeconds($override->expires_at, false);
                if ($secondsRemaining > 0) {
                    $ttl = min($ttl, max(1, $secondsRemaining));
                }
            }
        }

        $surviving = [];

        // Step 4 & Step 5: Role grants filtered by Feature Flags
        foreach ($roles as $role) {
            foreach ($role->permissions->pluck('name') as $permName) {
                if ($this->featureFlags->getBlockingFlagForPermission((string) $permName, $user) === null) {
                    $surviving[(string) $permName] = true;
                }
            }
        }

        // Step 3: Active allow overrides (unless Tier-1 platform config disabled the extension)
        foreach ($overrides->where('effect', 'allow') as $override) {
            $permName = $override->permission?->name;
            if ($permName && ! $this->featureFlags->isExtensionDisabledInConfig($permName)) {
                $surviving[$permName] = true;
            }
        }

        // Enforce signature.* role policy
        foreach (array_keys($surviving) as $permName) {
            if (! $this->passesSignaturePolicy($user, $permName)) {
                unset($surviving[$permName]);
            }
        }

        // Step 2: Active deny overrides always win over Steps 3 & 4
        foreach ($overrides->where('effect', 'deny') as $override) {
            $permName = $override->permission?->name;
            if ($permName) {
                unset($surviving[$permName]);
            }
        }

        return [array_keys($surviving), $ttl];
    }

    protected function loadActiveOverrides(User $user): Collection
    {
        if (! Schema::hasTable('iam_user_overrides')) {
            return collect();
        }

        return IamUserOverride::query()
            ->where('user_id', $user->id)
            ->active()
            ->with(['permission:id,name', 'grantedBy:id,name'])
            ->get();
    }
}
