<?php

declare(strict_types=1);

namespace App\Platform\Settings\Resolvers;

use App\Models\User;
use App\Platform\Contracts\SidebarCounterResolverContract;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class GenericModelCounterResolver implements SidebarCounterResolverContract
{
    /**
     * Memoized map of models using SoftDeletes to avoid repeated information_schema queries.
     *
     * @var array<string, bool>
     */
    protected static array $softDeleteModels = [];

    /**
     * @param  array<string, mixed>  $context
     */
    public function resolve(?Authenticatable $user = null, array $context = []): int
    {
        $model = $context['model'] ?? null;
        if (! is_string($model) || $model === '' || ! class_exists($model) || ! is_subclass_of($model, Model::class)) {
            return 0;
        }

        if ($model === User::class) {
            return app(UserCounterResolver::class)->resolve($user, $context);
        }

        $query = $model::query();
        $instance = new $model;
        $table = $instance->getTable();

        if ($this->modelUsesSoftDeletes($model)) {
            $query->whereNull($table.'.deleted_at');
        }

        $filters = is_array($context['filters'] ?? null) ? $context['filters'] : [];
        foreach ($filters as $field => $value) {
            $fieldName = (string) $field;
            if (! preg_match('/^[a-zA-Z0-9_.]+$/', $fieldName)) {
                continue;
            }

            $column = str_contains($fieldName, '.') ? $fieldName : $table.'.'.$fieldName;
            if (is_array($value)) {
                $query->whereIn($column, $value);
            } else {
                $query->where($column, $value);
            }
        }

        if ($user instanceof User && ! empty($context['role_filters']) && is_array($context['role_filters'])) {
            foreach ($user->getRoleNames() as $roleName) {
                if (isset($context['role_filters'][$roleName]) && is_array($context['role_filters'][$roleName])) {
                    foreach ($context['role_filters'][$roleName] as $f => $v) {
                        $fieldName = (string) $f;
                        if (! preg_match('/^[a-zA-Z0-9_.]+$/', $fieldName)) {
                            continue;
                        }
                        if (is_array($v)) {
                            $query->whereIn($fieldName, $v);
                        } else {
                            $query->where($fieldName, $v);
                        }
                    }
                    break;
                }
            }
        }

        if ($user && method_exists($model, 'scopeForActor')) {
            $query->forActor($user);
        }

        return (int) $query->count($table.'.id');
    }

    protected function modelUsesSoftDeletes(string $model): bool
    {
        if (! array_key_exists($model, static::$softDeleteModels)) {
            static::$softDeleteModels[$model] = in_array(
                SoftDeletes::class,
                class_uses_recursive($model),
                true
            );
        }

        return static::$softDeleteModels[$model];
    }
}
