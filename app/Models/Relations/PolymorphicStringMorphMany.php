<?php

namespace App\Models\Relations;

use Illuminate\Database\Eloquent\Relations\MorphMany;

class PolymorphicStringMorphMany extends MorphMany
{
    /**
     * Set the base constraints on the relation query.
     * Casts the parent key to string to prevent PostgreSQL
     * "operator does not exist: character varying = integer" errors.
     */
    public function addConstraints(): void
    {
        if (static::$constraints) {
            $this->getRelationQuery()->where($this->morphType, $this->morphClass);

            $parentKey = $this->getParentKey();
            $this->getRelationQuery()->where(
                $this->foreignKey,
                '=',
                $parentKey !== null ? (string) $parentKey : null
            );

            $this->getRelationQuery()->whereNotNull($this->foreignKey);
        }
    }

    /**
     * Set the constraints for an eager load of the relation.
     * Converts all local keys to string array to ensure PostgreSQL
     * compares character varying with character varying in WHERE IN clauses.
     */
    public function addEagerConstraints(array $models): void
    {
        $rawKeys = $this->getKeys($models, $this->localKey);

        $keys = array_values(array_unique(array_filter(
            array_map(fn ($k) => (string) $k, $rawKeys),
            fn ($k) => $k !== '' && $k !== null
        )));

        $this->whereInEager('whereIn', $this->foreignKey, $keys, $this->getRelationQuery());

        $this->getRelationQuery()->where($this->morphType, $this->morphClass);
    }
}
