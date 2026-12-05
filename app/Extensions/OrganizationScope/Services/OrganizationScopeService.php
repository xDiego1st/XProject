<?php

declare(strict_types=1);

namespace App\Extensions\OrganizationScope\Services;

use App\Extensions\OrganizationScope\Models\OrganizationUnit;
use App\Models\User;
use App\Platform\Iam\FeatureFlagService;
use App\Platform\Iam\IamUserScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

class OrganizationScopeService
{
    public const GLOBAL_VERSION_KEY = 'org_scope:global_version';

    public const USER_VERSION_PREFIX = 'org_scope:user_version:';

    public const CACHE_TTL_SECONDS = 300;

    public function globalVersion(): int
    {
        return max(1, (int) Cache::get(self::GLOBAL_VERSION_KEY, 1));
    }

    public function userVersion(int|string $userId): int
    {
        return max(1, (int) Cache::get(self::USER_VERSION_PREFIX.(string) $userId, 1));
    }

    public function userCacheKey(int|string $userId): string
    {
        return sprintf(
            'org_scope:v%d:u:%s:v%d:resolved',
            $this->globalVersion(),
            (string) $userId,
            $this->userVersion($userId)
        );
    }

    public function invalidateUser(User|int|string $user): void
    {
        $userId = $user instanceof User ? $user->getKey() : $user;
        if (! $userId) {
            return;
        }

        $key = self::USER_VERSION_PREFIX.(string) $userId;
        Cache::forever($key, $this->userVersion($userId) + 1);
    }

    public function invalidateAll(): void
    {
        Cache::forever(self::GLOBAL_VERSION_KEY, $this->globalVersion() + 1);
    }

    public function isExtensionEnabled(?User $user = null): bool
    {
        if (! (bool) config('platform.extensions.organization_scope.enabled', true)) {
            return false;
        }

        try {
            return app(FeatureFlagService::class)->isEnabled('module.organization_scope', $user);
        } catch (Throwable) {
            return false;
        }
    }

    public function canBypassScope(?User $user = null): bool
    {
        if (! $user instanceof User) {
            return false;
        }

        if ($user->hasRole('SUPER-ADMIN') || $user->highestRoleLevel() >= (int) config('platform.role_scale.SUPER-ADMIN', 100)) {
            return true;
        }

        try {
            return $user->can('iam.scopes.bypass');
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Resolve all allowed OrganizationUnit IDs, codes, and grouped scope values for a user.
     * Fail-closed on unauthenticated users, disabled extension, or missing tables.
     *
     * @return array{
     *     bypass: bool,
     *     unit_ids: array<int, int>,
     *     unit_codes: array<int, string>,
     *     scopes: array<string, array<int, string>>,
     *     has_unit_scopes: bool,
     * }
     */
    public function resolveForUser(?User $user): array
    {
        $empty = [
            'bypass' => false,
            'unit_ids' => [],
            'unit_codes' => [],
            'scopes' => [],
            'has_unit_scopes' => false,
        ];

        if (! $user instanceof User) {
            return $empty;
        }

        if ($this->canBypassScope($user)) {
            return [
                'bypass' => true,
                'unit_ids' => [],
                'unit_codes' => [],
                'scopes' => [],
                'has_unit_scopes' => false,
            ];
        }

        if (! $this->isExtensionEnabled($user)) {
            return $empty;
        }

        if (! Schema::hasTable('iam_user_scopes')) {
            return $empty;
        }

        $cacheKey = $this->userCacheKey($user->getKey());

        return Cache::remember($cacheKey, self::CACHE_TTL_SECONDS, function () use ($user, $empty): array {
            try {
                $rows = IamUserScope::query()
                    ->forUser((int) $user->getKey())
                    ->active()
                    ->get(['scope_type', 'scope_value']);

                if ($rows->isEmpty()) {
                    return $empty;
                }

                $grouped = [];
                foreach ($rows as $row) {
                    $type = trim((string) $row->scope_type);
                    $val = trim((string) $row->scope_value);

                    if ($type === '' || $val === '' || ! IamUserScope::isAllowedScopeType($type)) {
                        continue;
                    }

                    $grouped[$type][] = $val;
                }

                if ($grouped === []) {
                    return $empty;
                }

                $unitIds = [];
                $unitCodes = [];
                $hasUnitScopes = isset($grouped[IamUserScope::TYPE_ORGANIZATION_UNIT]);

                if ($hasUnitScopes && Schema::hasTable('organization_units')) {
                    [$unitIds, $unitCodes] = $this->expandOrganizationUnitHierarchy($grouped[IamUserScope::TYPE_ORGANIZATION_UNIT]);
                    $grouped[IamUserScope::TYPE_ORGANIZATION_UNIT] = $unitCodes;
                } elseif ($hasUnitScopes) {
                    $grouped[IamUserScope::TYPE_ORGANIZATION_UNIT] = [];
                }

                foreach ($grouped as $type => $vals) {
                    $grouped[$type] = array_values(array_unique($vals));
                }

                return [
                    'bypass' => false,
                    'unit_ids' => $unitIds,
                    'unit_codes' => $unitCodes,
                    'scopes' => $grouped,
                    'has_unit_scopes' => $hasUnitScopes,
                ];
            } catch (Throwable) {
                return $empty;
            }
        });
    }

    /**
     * @return array<int, int>
     */
    public function allowedUnitIds(?User $user = null): array
    {
        $resolved = $this->resolveForUser($user ?? auth()->user());

        return $resolved['unit_ids'];
    }

    /**
     * @return array<int, string>
     */
    public function allowedUnitCodes(?User $user = null): array
    {
        $resolved = $this->resolveForUser($user ?? auth()->user());

        return $resolved['unit_codes'];
    }

    /**
     * @return array<int, string>
     */
    public function allowedScopeValues(?User $user = null, string $scopeType = IamUserScope::TYPE_ORGANIZATION_UNIT): array
    {
        $resolved = $this->resolveForUser($user ?? auth()->user());

        return $resolved['scopes'][$scopeType] ?? [];
    }

    public function findActiveUnit(string|int $valueOrId): ?OrganizationUnit
    {
        if (! Schema::hasTable('organization_units')) {
            return null;
        }

        $raw = trim((string) $valueOrId);
        if ($raw === '') {
            return null;
        }

        $unit = OrganizationUnit::query()
            ->active()
            ->where('code', $raw)
            ->first();

        if (! $unit && ctype_digit($raw)) {
            $unit = OrganizationUnit::query()
                ->active()
                ->whereKey((int) $raw)
                ->first();
        }

        return $unit;
    }

    /**
     * Build hierarchical Select2 options for OrganizationUnit parent selection (value = unit id).
     *
     * @return array<int, array{value: string, label: string, code: string, depth: int}>
     */
    public function buildTreeOptions(bool $onlyActive = true, ?int $excludeSubtreeOfId = null): array
    {
        if (! Schema::hasTable('organization_units')) {
            return [];
        }

        $query = OrganizationUnit::query()
            ->select(['id', 'parent_id', 'code', 'name', 'type', 'is_active'])
            ->orderBy('name');

        if ($onlyActive) {
            $query->where('is_active', true);
        }

        $units = $query->get();

        $excludedIds = [];
        if ($excludeSubtreeOfId !== null && $excludeSubtreeOfId > 0) {
            $target = $units->firstWhere('id', $excludeSubtreeOfId)
                ?? OrganizationUnit::query()->find($excludeSubtreeOfId);

            if ($target instanceof OrganizationUnit) {
                $excludedIds = array_flip($target->selfAndDescendantIds(onlyActive: false));
            }
        }

        $byParent = [];
        $allIds = [];
        foreach ($units as $unit) {
            $id = (int) $unit->id;
            if (isset($excludedIds[$id])) {
                continue;
            }
            $allIds[$id] = true;
            $parentKey = $unit->parent_id !== null ? (int) $unit->parent_id : 0;
            $byParent[$parentKey][] = $unit;
        }

        $options = [];
        $visited = [];

        $walk = function (int $parentKey, int $depth) use (&$walk, &$options, &$visited, $byParent): void {
            foreach ($byParent[$parentKey] ?? [] as $unit) {
                $id = (int) $unit->id;
                if (isset($visited[$id])) {
                    continue;
                }
                $visited[$id] = true;

                $prefix = $depth > 0 ? str_repeat('— ', $depth).'↳ ' : '';
                $options[] = [
                    'value' => (string) $id,
                    'code' => (string) $unit->code,
                    'label' => "{$prefix}{$unit->code} — {$unit->name}",
                    'depth' => $depth,
                ];

                $walk($id, $depth + 1);
            }
        };

        $walk(0, 0);

        // Append orphans whose parent was inactive/excluded/deleted
        foreach ($units as $unit) {
            $id = (int) $unit->id;
            if (isset($excludedIds[$id]) || isset($visited[$id])) {
                continue;
            }
            if ($unit->parent_id !== null && ! isset($allIds[(int) $unit->parent_id])) {
                $options[] = [
                    'value' => (string) $id,
                    'code' => (string) $unit->code,
                    'label' => "{$unit->code} — {$unit->name}",
                    'depth' => 0,
                ];
                $walk($id, 1);
            }
        }

        return $options;
    }

    /**
     * Build hierarchical Select2 options for IamUserScope assignment (value = unit code).
     *
     * @return array<int, array{value: string, label: string, id: int, depth: int}>
     */
    public function buildScopeSelectOptions(bool $onlyActive = true): array
    {
        return array_map(static function (array $item): array {
            return [
                'value' => $item['code'],
                'label' => $item['label'],
                'id' => (int) $item['value'],
                'depth' => $item['depth'],
            ];
        }, $this->buildTreeOptions($onlyActive));
    }

    /**
     * Apply fail-closed user data scoping to an Eloquent Builder.
     *
     * @param  array<string, string>  $columnMapping
     */
    public function applyScopeToQuery(Builder $query, ?User $user = null, array $columnMapping = []): Builder
    {
        $resolvedUser = $user ?? auth()->user();

        if (! $resolvedUser instanceof User) {
            return $query->whereRaw('1 = 0');
        }

        $resolved = $this->resolveForUser($resolvedUser);

        if ($resolved['bypass'] === true) {
            return $query;
        }

        $scopes = $resolved['scopes'];
        if ($scopes === []) {
            return $query->whereRaw('1 = 0');
        }

        $model = $query->getModel();
        $table = $model->getTable();
        $appliedAny = false;

        if ($resolved['has_unit_scopes']) {
            $unitColumn = $columnMapping[IamUserScope::TYPE_ORGANIZATION_UNIT]
                ?? $columnMapping['organization_unit_id']
                ?? $columnMapping['organization_unit_code']
                ?? $this->detectOrganizationUnitColumn($table);

            $isCodeColumn = $unitColumn === 'organization_unit_code'
                || $unitColumn === 'unit_code'
                || str_ends_with($unitColumn, '_code');

            $allowedValues = $isCodeColumn ? $resolved['unit_codes'] : $resolved['unit_ids'];

            if ($allowedValues === []) {
                return $query->whereRaw('1 = 0');
            }

            $query->whereIn($model->qualifyColumn($unitColumn), $allowedValues);
            $appliedAny = true;
        }

        foreach ($scopes as $scopeType => $values) {
            if ($scopeType === IamUserScope::TYPE_ORGANIZATION_UNIT) {
                continue;
            }

            if (! IamUserScope::isAllowedScopeType($scopeType) || $values === []) {
                return $query->whereRaw('1 = 0');
            }

            $column = $this->resolveColumnForScopeType($scopeType, $columnMapping);
            $query->whereIn($model->qualifyColumn($column), $values);
            $appliedAny = true;
        }

        if (! $appliedAny) {
            return $query->whereRaw('1 = 0');
        }

        return $query;
    }

    /**
     * @param  array<int, string>  $rawScopeValues
     * @return array{0: array<int, int>, 1: array<int, string>}
     */
    protected function expandOrganizationUnitHierarchy(array $rawScopeValues): array
    {
        $units = OrganizationUnit::query()
            ->select(['id', 'parent_id', 'code', 'is_active'])
            ->get();

        if ($units->isEmpty()) {
            return [[], []];
        }

        $byId = [];
        $byCode = [];
        $childrenMap = [];

        foreach ($units as $unit) {
            $id = (int) $unit->id;
            $code = (string) $unit->code;
            $byId[$id] = $unit;
            $byCode[$code] = $unit;

            if ($unit->parent_id !== null) {
                $childrenMap[(int) $unit->parent_id][] = $id;
            }
        }

        $queue = [];
        foreach ($rawScopeValues as $raw) {
            $val = trim((string) $raw);
            if ($val === '') {
                continue;
            }

            $matched = $byCode[$val] ?? null;
            if (! $matched && ctype_digit($val)) {
                $matched = $byId[(int) $val] ?? null;
            }

            if ($matched && (bool) $matched->is_active) {
                $queue[] = (int) $matched->id;
            }
        }

        if ($queue === []) {
            return [[], []];
        }

        $visited = [];
        $allowedIds = [];
        $allowedCodes = [];

        while ($queue !== []) {
            $currentId = array_shift($queue);
            if ($currentId === null || isset($visited[$currentId])) {
                continue;
            }

            $visited[$currentId] = true;
            $unit = $byId[$currentId] ?? null;

            if (! $unit || ! (bool) $unit->is_active) {
                continue;
            }

            $allowedIds[] = $currentId;
            $allowedCodes[] = (string) $unit->code;

            foreach ($childrenMap[$currentId] ?? [] as $childId) {
                if (! isset($visited[$childId])) {
                    $queue[] = $childId;
                }
            }
        }

        return [
            array_values(array_unique($allowedIds)),
            array_values(array_unique($allowedCodes)),
        ];
    }

    protected function detectOrganizationUnitColumn(string $table): string
    {
        try {
            if (Schema::hasColumn($table, 'organization_unit_id')) {
                return 'organization_unit_id';
            }
            if (Schema::hasColumn($table, 'organization_unit_code')) {
                return 'organization_unit_code';
            }
        } catch (Throwable) {
            // Fallback cleanly if schema inspection fails
        }

        return 'organization_unit_id';
    }

    /**
     * @param  array<string, string>  $columnMapping
     */
    protected function resolveColumnForScopeType(string $scopeType, array $columnMapping): string
    {
        if (isset($columnMapping[$scopeType])) {
            return $columnMapping[$scopeType];
        }

        return match ($scopeType) {
            IamUserScope::TYPE_DEPARTMENT => $columnMapping['department_id'] ?? $columnMapping['department_code'] ?? 'department',
            IamUserScope::TYPE_BRANCH => $columnMapping['branch_id'] ?? $columnMapping['branch_code'] ?? 'branch',
            IamUserScope::TYPE_PROJECT_CODE => 'project_code',
            IamUserScope::TYPE_UNIT_KERJA => $columnMapping['unit_kerja_id'] ?? 'unit_kerja_id',
            default => $scopeType,
        };
    }
}
