<?php

namespace App\Services\Filter;

use Illuminate\Database\Eloquent\Builder;

/**
 * TableFilterService
 *
 * Central service for applying dynamic filters to Eloquent queries.
 * Used by Livewire table components via the WithTableFilter trait.
 *
 * Filter definition format:
 *
 *   'f_kecamatan' => ['field' => 'kecamatan', 'operator' => 'exact'],
 *   'f_nama'      => ['field' => 'name',      'operator' => 'like'],
 *   'f_status'    => ['field' => 'active',     'operator' => 'boolean'],
 *   'f_role'      => [
 *       'type'     => 'relation',
 *       'relation' => 'roles',
 *       'field'    => 'name',
 *       'operator' => 'exact',
 *   ],
 *   'f_nop'       => [
 *       'type'     => 'callback',
 *       'callback' => fn($query, $value) => ...,
 *   ],
 *   'f_rw'        => [
 *       'type'      => 'json_path',
 *       'json_path' => "answers->'informasi_alamat'->>'rw'",
 *       'operator'  => 'like',
 *   ],
 */
class TableFilterService
{
    /**
     * Apply filters to a query based on filter definitions.
     *
     * @param  Builder  $query  The Eloquent query builder
     * @param  array  $filterValues  Associative array of filter key => current value
     * @param  array  $filterDefinitions  Associative array of filter key => definition
     */
    public static function apply(Builder $query, array $filterValues, array $filterDefinitions): Builder
    {
        foreach ($filterDefinitions as $filterKey => $definition) {
            $value = $filterValues[$filterKey] ?? null;

            // Skip empty filters (null, empty string)
            if (static::isEmpty($value)) {
                continue;
            }

            // Determine filter type
            $type = $definition['type'] ?? 'column';

            match ($type) {
                'column' => static::applyColumnFilter($query, $definition, $value),
                'relation' => static::applyRelationFilter($query, $definition, $value),
                'json_path' => static::applyJsonPathFilter($query, $definition, $value),
                'callback' => static::applyCallbackFilter($query, $definition, $value),
                default => null,  // Gracefully ignore unknown filter types
            };
        }

        return $query;
    }

    /**
     * Apply inline per-column searches to a query.
     *
     * @param  array  $columnSearch  Associative array of column => value
     * @param  array  $columnDefinitions  Array of column definitions
     */
    public static function applyColumnSearch(Builder $query, array $columnSearch, array $columnDefinitions): Builder
    {
        // Map definitions by their 'key' for quick lookup
        $definitionsByKey = [];
        foreach ($columnDefinitions as $def) {
            $key = $def['key'] ?? null;
            if ($key) {
                $definitionsByKey[$key] = $def;
            }
        }

        foreach ($columnSearch as $col => $val) {
            if (static::isEmpty($val)) {
                continue;
            }

            $def = $definitionsByKey[$col] ?? null;

            // Strict allowlist: reject any column key not declared in component's columnFilterFields()
            if ($def === null) {
                continue;
            }

            // If the column defines its own special type (like callback or json_path)
            if (isset($def['type']) && in_array($def['type'], ['callback', 'relation', 'json_path'], true)) {
                // Call the main apply logic for this single item
                static::apply($query, [$col => $val], [$col => $def]);

                continue;
            }

            // Determine field and operator (fix operator precedence bug)
            $field = $def['field'] ?? $def['column'] ?? $col;
            $operator = $def['operator'] ?? ((($def['type'] ?? 'text') === 'select') ? 'exact' : 'like');

            // Allow explicit overrides for boolean
            if (($def['type'] ?? '') === 'boolean') {
                $operator = 'boolean';
            }

            $filterDef = [
                'type' => 'column',
                'field' => $field,
                'operator' => $operator,
                'true_values' => $def['true_values'] ?? [1, '1', true, 'true'],
                'false_values' => $def['false_values'] ?? [0, '0', false, 'false'],
            ];

            static::applyColumnFilter($query, $filterDef, $val);
        }

        return $query;
    }

    /**
     * Check if a filter value should be considered "empty" (skip filtering).
     */
    protected static function isEmpty(mixed $value): bool
    {
        // Allow boolean false and integer 0 as valid filter values
        if ($value === false || $value === 0 || $value === '0') {
            return false;
        }

        return $value === null || $value === '' || (is_array($value) && empty($value));
    }

    /**
     * Apply a direct column filter.
     */
    protected static function applyColumnFilter(Builder $query, array $definition, mixed $value): void
    {
        $field = $definition['field'] ?? $definition['column'] ?? null;
        $operator = $definition['operator'] ?? 'exact';

        if (! is_string($field) || $field === '' || ! preg_match('/^[a-zA-Z_][a-zA-Z0-9_.]*$/', $field)) {
            return;
        }

        $allowedOperators = ['exact', 'like', 'like_prefix', 'boolean', '=', '!=', '<', '<=', '>', '>='];
        if (! in_array($operator, $allowedOperators, true)) {
            $operator = 'exact';
        }

        $likeOp = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';

        match ($operator) {
            'exact' => $query->where($field, $value),
            'like' => $query->where($field, $likeOp, '%'.$value.'%'),
            'like_prefix' => $query->where($field, $likeOp, $value.'%'),
            'boolean' => static::applyBooleanFilter($query, $field, $value, $definition),
            default => $query->where($field, $operator, $value),
        };
    }

    /**
     * Apply a boolean filter with flexible value handling.
     */
    protected static function applyBooleanFilter(Builder $query, string $field, mixed $value, array $definition): void
    {
        // Support custom true/false value mappings
        $trueValues = $definition['true_values'] ?? [true, 1, '1', 'true', 'yes'];
        $falseValues = $definition['false_values'] ?? [false, 0, '0', 'false', 'no'];

        if (in_array($value, $trueValues, false)) {
            $query->where($field, true);
        } elseif (in_array($value, $falseValues, false)) {
            if ($definition['include_null'] ?? false) {
                $query->where(function ($q) use ($field) {
                    $q->where($field, false)->orWhereNull($field);
                });
            } else {
                $query->where($field, false);
            }
        }
    }

    /**
     * Apply a filter via a model relation.
     */
    protected static function applyRelationFilter(Builder $query, array $definition, mixed $value): void
    {
        $relation = $definition['relation'] ?? null;
        $field = $definition['field'] ?? null;
        $operator = $definition['operator'] ?? 'exact';

        if (! $relation || ! $field) {
            return;
        }

        $likeOp = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';

        $query->whereHas($relation, function (Builder $q) use ($field, $operator, $value, $likeOp) {
            match ($operator) {
                'exact' => $q->where($field, $value),
                'like' => $q->where($field, $likeOp, '%'.$value.'%'),
                'like_prefix' => $q->where($field, $likeOp, $value.'%'),
                default => $q->where($field, $operator, $value),
            };
        });
    }

    /**
     * Apply a filter on a JSON column path (PostgreSQL syntax).
     */
    protected static function applyJsonPathFilter(Builder $query, array $definition, mixed $value): void
    {
        $jsonPath = $definition['json_path'] ?? null;
        $operator = $definition['operator'] ?? 'like';

        if (! is_string($jsonPath) || $jsonPath === '') {
            return;
        }

        // Validate PostgreSQL JSON path expression strictly (e.g. answers->'informasi_alamat'->>'rw')
        if (! preg_match("/^[a-zA-Z_][a-zA-Z0-9_.]*(?:->>?'[a-zA-Z0-9_.-]+')+$/", trim($jsonPath))) {
            throw new \InvalidArgumentException('Format json_path tidak valid.');
        }

        $likeSqlOp = $query->getConnection()->getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';

        match ($operator) {
            'exact' => $query->whereRaw("{$jsonPath} = ?", [$value]),
            'like' => $query->whereRaw("{$jsonPath} {$likeSqlOp} ?", ['%'.$value.'%']),
            'not_null' => $query->whereRaw("({$jsonPath}) IS NOT NULL AND ({$jsonPath}) != '' AND ({$jsonPath}) != 'null'"),
            'is_null' => $query->whereRaw("({$jsonPath}) IS NULL"),
            default => $query->whereRaw("{$jsonPath} {$likeSqlOp} ?", ['%'.$value.'%']),
        };
    }

    /**
     * Apply a filter via a custom callback.
     */
    protected static function applyCallbackFilter(Builder $query, array $definition, mixed $value): void
    {
        $callback = $definition['callback'] ?? null;

        if (is_callable($callback)) {
            $callback($query, $value);
        }
    }
}
