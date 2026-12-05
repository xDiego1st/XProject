<?php

namespace App\Traits;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Trait HasRowLevelSecurity
 *
 * Memberikan fitur Row Level Security dinamis berbasis Spatie Permission/Role.
 * Model dapat meng-override konfigurasi dengan mendefinisikan method getRowSecurityMap().
 */
trait HasRowLevelSecurity
{
    /**
     * Scope: Filter query berdasarkan Role atau Permission user yang login.
     *
     * Penggunaan:
     *   Model::forActor($user)->get();
     *   Model::query()->forActor($user)->paginate(10);
     */
    public function scopeForActor(Builder $query, ?User $actor = null): Builder
    {
        if (! $actor) {
            return $query->whereRaw('1=0');
        }

        // 1. Cek Global Access
        if (method_exists($this, 'hasGlobalAccess')) {
            if ($this->hasGlobalAccess($actor)) {
                return $query;
            }
        } else {
            // Default global access
            $globalPerm = 'view all '.$this->getTable();
            if ($actor->can($globalPerm) || $actor->hasRole(config('app.super_admin_role', 'SUPER-ADMIN'))) {
                return $query;
            }
        }

        // 2. Cek Custom Mapping (Role / Permission -> Scope Rule)
        if (method_exists($this, 'getRowSecurityMap')) {
            $map = $this->getRowSecurityMap();

            foreach ($map as $roleOrPerm => $rule) {
                if ($actor->hasRole($roleOrPerm) || $actor->can($roleOrPerm)) {
                    // a) Jika rule berupa callback/closure
                    if (is_callable($rule)) {
                        return $rule($query, $actor);
                    }

                    // b) Jika rule via relasi (contoh: ['relation' => 'kelurahan', 'column' => 'kecamatan_id', 'user_attr' => 'kecamatan_id'])
                    if (is_array($rule) && isset($rule['relation'])) {
                        return $query->whereHas($rule['relation'], function ($q) use ($rule, $actor) {
                            $q->where($rule['column'], $actor->{$rule['user_attr']});
                        });
                    }

                    // c) Jika rule column biasa (contoh: ['column' => 'kelurahan_id', 'user_attr' => 'kelurahan_id'])
                    if (is_array($rule) && isset($rule['column'])) {
                        return $query->where($this->getTable().'.'.$rule['column'], $actor->{$rule['user_attr']});
                    }
                }
            }
        }

        // 3. Fallback ke Ownership (Personal Data)
        $ownerCol = property_exists($this, 'ownerColumn') ? $this->ownerColumn : 'created_by';
        $ownPerm = 'view own '.$this->getTable();

        if ($actor->can($ownPerm) || $actor->hasRole('USER')) {
            return $query->where($this->getTable().'.'.$ownerCol, $actor->id);
        }

        // 4. Default: Deny
        return $query->whereRaw('1=0');
    }
}
