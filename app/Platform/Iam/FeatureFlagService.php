<?php

declare(strict_types=1);

namespace App\Platform\Iam;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission as SpatiePermission;

class FeatureFlagService
{
    /**
     * Permission prefix to platform extension feature flag mapping.
     *
     * @var array<string, string>
     */
    private const MODULE_PERMISSION_PREFIXES = [
        'surveys.' => 'module.dynamic_forms',
        'formanswer.' => 'module.dynamic_forms',
        'dynamic_forms.' => 'module.dynamic_forms',
        'forms.' => 'module.dynamic_forms',
        'services.' => 'module.service_catalog',
        'service_catalog.' => 'module.service_catalog',
        'import_export.' => 'module.import_export',
        'import.' => 'module.import_export',
        'export.' => 'module.import_export',
        'campaigns.' => 'module.campaigns',
        'organization_scope.' => 'module.organization_scope',
        'scopes.' => 'module.organization_scope',
        'letter-formats.' => 'module.document_numbering',
        'document_numbering.' => 'module.document_numbering',
        'signature.' => 'module.digital_signature',
        'digital_signature.' => 'module.digital_signature',
        'api_access_keys.' => 'module.api_access_keys',
        'access_keys.' => 'module.api_access_keys',
        'access-keys.' => 'module.api_access_keys',
        'visitor_analytics.' => 'module.visitor_analytics',
        'visitor.' => 'module.visitor_analytics',
        'short_urls.' => 'module.short_urls',
    ];

    /**
     * Evaluate whether a feature flag is enabled (optionally scoped to a user/role).
     */
    public function isEnabled(string $key, ?User $user = null): bool
    {
        // Tier 1 (DEC-05): config/platform.php hard-gates extension modules
        if (str_starts_with($key, 'module.')) {
            $extensionKey = substr($key, 7);
            if (! (bool) config("platform.extensions.{$extensionKey}.enabled", true)) {
                return false;
            }
        }

        $catalog = $this->getCatalog();
        if (! isset($catalog[$key])) {
            return true;
        }

        $flag = $catalog[$key];
        $now = now();

        if (! empty($flag['starts_at']) && Carbon::parse($flag['starts_at'])->isFuture()) {
            return false;
        }

        if (! empty($flag['ends_at']) && Carbon::parse($flag['ends_at'])->isPast()) {
            return false;
        }

        $globalEnabled = (bool) ($flag['is_enabled'] ?? false);

        if ($user !== null) {
            $userTarget = $flag['user_targets'][(int) $user->id] ?? null;
            if ($userTarget !== null) {
                return (bool) $userTarget;
            }

            $roleIds = $user->roles->pluck('id')->map(static fn ($id): int => (int) $id)->all();
            if ($roleIds !== [] && ! empty($flag['role_targets'])) {
                $matchedRoleStates = [];
                foreach ($roleIds as $roleId) {
                    if (array_key_exists($roleId, $flag['role_targets'])) {
                        $matchedRoleStates[] = (bool) $flag['role_targets'][$roleId];
                    }
                }

                if ($matchedRoleStates !== []) {
                    // Explicit role target overrides global state:
                    // If global is ON and any role target turns it OFF => false
                    // If global is OFF and any role target turns it ON => true
                    if ($globalEnabled && in_array(false, $matchedRoleStates, true)) {
                        return false;
                    }
                    if (! $globalEnabled && in_array(true, $matchedRoleStates, true)) {
                        return true;
                    }
                }
            }
        }

        if (! $globalEnabled) {
            return false;
        }

        if (! empty($flag['conditions']) && ! $this->passesConditions($flag['conditions'], $user)) {
            return false;
        }

        $rollout = (int) ($flag['rollout_percentage'] ?? 100);
        if ($rollout < 100) {
            if ($rollout <= 0 || $user === null) {
                return false;
            }

            $bucket = abs(crc32($key.':'.$user->id)) % 100;

            return $bucket < $rollout;
        }

        return true;
    }

    /**
     * Get all feature flag keys disabled for the given user.
     *
     * @return array<int, string>
     */
    public function getDisabledFlagsForUser(?User $user = null): array
    {
        if ($user !== null) {
            $cacheKey = IamCacheManager::userDisabledFlagsKey($user->id);

            return Cache::remember($cacheKey, 3600, function () use ($user): array {
                return $this->computeDisabledFlags($user);
            });
        }

        return $this->computeDisabledFlags(null);
    }

    /**
     * Check whether a permission is blocked by any disabled feature flag for this user.
     * Returns the blocking flag key or null if allowed.
     */
    public function getBlockingFlagForPermission(string $permission, ?User $user = null): ?string
    {
        $candidateFlags = $this->getFlagsForPermission($permission);
        foreach ($candidateFlags as $flagKey) {
            if (! $this->isEnabled($flagKey, $user)) {
                return $flagKey;
            }
        }

        return null;
    }

    /**
     * Check whether Tier-1 config/platform.php disabled the extension owning this permission.
     */
    public function isExtensionDisabledInConfig(string $permission): bool
    {
        foreach ($this->getFlagsForPermission($permission) as $flagKey) {
            if (str_starts_with($flagKey, 'module.')) {
                $extensionKey = substr($flagKey, 7);
                if (! (bool) config("platform.extensions.{$extensionKey}.enabled", true)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Resolve all feature flag keys associated with a given permission name.
     *
     * @return array<int, string>
     */
    public function getFlagsForPermission(string $permission): array
    {
        $flags = [];

        // 1. Explicit iam_route_permissions mapping
        $routePermFlags = $this->getPermissionFlagMap();
        if (! empty($routePermFlags[$permission])) {
            foreach ($routePermFlags[$permission] as $flagKey) {
                $flags[$flagKey] = true;
            }
        }

        // 2. Prefix-based module.<key> mapping
        foreach (self::MODULE_PERMISSION_PREFIXES as $prefix => $flagKey) {
            if (str_starts_with($permission, $prefix)) {
                $flags[$flagKey] = true;
            }
        }

        // 3. Permission metadata 'module' column if it matches a platform extension
        $permModules = $this->getPermissionModuleMap();
        if (! empty($permModules[$permission])) {
            $mod = (string) $permModules[$permission];
            $candidate = str_starts_with($mod, 'module.') ? $mod : 'module.'.$mod;
            if (array_key_exists(substr($candidate, 7), (array) config('platform.extensions', []))) {
                $flags[$candidate] = true;
            }
        }

        return array_keys($flags);
    }

    public function invalidateCache(?User $user = null): void
    {
        if ($user !== null) {
            IamCacheManager::invalidateUser($user);
        }
        IamCacheManager::invalidateFeatureFlags();
    }

    public function invalidateAllCache(): void
    {
        IamCacheManager::invalidateFeatureFlags();
    }

    /**
     * @return array<int, string>
     */
    private function computeDisabledFlags(?User $user): array
    {
        $keys = [];
        foreach (array_keys((array) config('platform.extensions', [])) as $ext) {
            $keys["module.{$ext}"] = true;
        }
        foreach (array_keys($this->getCatalog()) as $flagKey) {
            $keys[$flagKey] = true;
        }

        $disabled = [];
        foreach (array_keys($keys) as $flagKey) {
            if (! $this->isEnabled($flagKey, $user)) {
                $disabled[] = $flagKey;
            }
        }

        return $disabled;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function getCatalog(): array
    {
        $cacheKey = IamCacheManager::featureFlagsCatalogKey();

        return Cache::remember($cacheKey, 3600, function (): array {
            if (! Schema::hasTable('iam_feature_flags')) {
                return [];
            }

            $hasTargets = Schema::hasTable('iam_feature_flag_targets');
            $query = IamFeatureFlag::query();
            if ($hasTargets) {
                $query->with('targets');
            }

            $catalog = [];
            foreach ($query->get() as $flag) {
                $userTargets = [];
                $roleTargets = [];

                if ($hasTargets) {
                    foreach ($flag->targets as $target) {
                        if ($target->target_type === 'user') {
                            $userTargets[(int) $target->target_id] = (bool) $target->is_enabled;
                        } elseif ($target->target_type === 'role') {
                            $roleTargets[(int) $target->target_id] = (bool) $target->is_enabled;
                        }
                    }
                }

                $catalog[$flag->key] = [
                    'id' => $flag->id,
                    'key' => $flag->key,
                    'is_enabled' => (bool) $flag->is_enabled,
                    'rollout_percentage' => (int) ($flag->rollout_percentage ?? 100),
                    'conditions' => is_array($flag->conditions) ? $flag->conditions : [],
                    'starts_at' => $flag->starts_at?->toIso8601String(),
                    'ends_at' => $flag->ends_at?->toIso8601String(),
                    'user_targets' => $userTargets,
                    'role_targets' => $roleTargets,
                ];
            }

            return $catalog;
        });
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function getPermissionFlagMap(): array
    {
        $cacheKey = IamCacheManager::routePermissionsMapKey().':flags';

        return Cache::remember($cacheKey, 3600, function (): array {
            if (! Schema::hasTable('iam_route_permissions') || ! Schema::hasTable('iam_feature_flags')) {
                return [];
            }

            $rows = IamRoutePermission::query()
                ->where('is_active', true)
                ->whereNotNull('feature_flag_id')
                ->whereNotNull('permission_id')
                ->with(['permission:id,name', 'featureFlag:id,key'])
                ->get();

            $map = [];
            foreach ($rows as $row) {
                $permName = $row->permission?->name;
                $flagKey = $row->featureFlag?->key;
                if ($permName && $flagKey) {
                    $map[$permName][] = $flagKey;
                }
            }

            return $map;
        });
    }

    /**
     * @return array<string, string>
     */
    private function getPermissionModuleMap(): array
    {
        $cacheKey = IamCacheManager::routePermissionsMapKey().':perm_modules';

        return Cache::remember($cacheKey, 3600, function (): array {
            if (! Schema::hasTable('permissions') || ! Schema::hasColumn('permissions', 'module')) {
                return [];
            }

            return SpatiePermission::query()
                ->whereNotNull('module')
                ->pluck('module', 'name')
                ->toArray();
        });
    }

    /**
     * Evaluate structured feature flag conditions against environment and user attributes.
     *
     * @param  array<string, mixed>  $conditions
     */
    private function passesConditions(array $conditions, ?User $user): bool
    {
        if ($conditions === []) {
            return true;
        }

        // Environment condition: ['environments' => ['local', 'staging']] or ['env' => 'production']
        $environments = $conditions['environments'] ?? $conditions['env'] ?? null;
        if (! empty($environments)) {
            $allowedEnvs = array_map('strtolower', (array) $environments);
            if (! in_array(strtolower((string) app()->environment()), $allowedEnvs, true)) {
                return false;
            }
        }

        // Role condition: ['roles' => ['ADMIN', 'MANAGER']]
        if (! empty($conditions['roles']) && is_array($conditions['roles'])) {
            if ($user === null || ! $user->hasAnyRole($conditions['roles'])) {
                return false;
            }
        }

        // Specific user IDs condition: ['user_ids' => [1, 2]]
        if (! empty($conditions['user_ids']) && is_array($conditions['user_ids'])) {
            $allowedIds = array_map('intval', $conditions['user_ids']);
            if ($user === null || ! in_array((int) $user->id, $allowedIds, true)) {
                return false;
            }
        }

        // Email domain condition: ['email_domains' => ['example.com']]
        if (! empty($conditions['email_domains']) && is_array($conditions['email_domains'])) {
            if ($user === null || empty($user->email) || ! str_contains((string) $user->email, '@')) {
                return false;
            }

            $domain = strtolower((string) substr(strrchr((string) $user->email, '@'), 1));
            $allowedDomains = array_map(static fn ($d): string => ltrim(strtolower((string) $d), '@'), $conditions['email_domains']);
            if (! in_array($domain, $allowedDomains, true)) {
                return false;
            }
        }

        // Minimum role level condition: ['min_role_level' => 50]
        if (isset($conditions['min_role_level']) && is_numeric($conditions['min_role_level'])) {
            if ($user === null || $user->highestRoleLevel() < (int) $conditions['min_role_level']) {
                return false;
            }
        }

        return true;
    }
}
