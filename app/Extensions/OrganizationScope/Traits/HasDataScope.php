<?php

declare(strict_types=1);

namespace App\Extensions\OrganizationScope\Traits;

use App\Extensions\OrganizationScope\Services\OrganizationScopeService;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Throwable;

trait HasDataScope
{
    /**
     * Apply fail-closed hierarchical data scope filtering to an Eloquent query.
     *
     * Non-SUPER-ADMIN users without active scopes (or when extension checks fail)
     * receive 0 rows (`1 = 0`) unless they hold explicit `iam.scopes.bypass` permission.
     */
    public function scopeApplyUserScope(Builder $query, ?User $user = null): Builder
    {
        try {
            $columnMapping = property_exists($this, 'scopeColumnMapping') && is_array($this->scopeColumnMapping)
                ? $this->scopeColumnMapping
                : [];

            $service = app()->bound(OrganizationScopeService::class)
                ? app(OrganizationScopeService::class)
                : new OrganizationScopeService;

            return $service->applyScopeToQuery($query, $user, $columnMapping);
        } catch (Throwable) {
            return $query->whereRaw('1 = 0');
        }
    }

    /**
     * Resolve custom column mapping for a given scope key or default column.
     */
    protected function getScopeColumn(string $defaultColumn): string
    {
        $mapping = property_exists($this, 'scopeColumnMapping') && is_array($this->scopeColumnMapping)
            ? $this->scopeColumnMapping
            : [];

        return $mapping[$defaultColumn] ?? $defaultColumn;
    }
}
