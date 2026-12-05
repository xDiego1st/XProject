<?php

namespace App\Traits;

use App\Models\Relations\PolymorphicStringMorphMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Spatie\MediaLibrary\InteractsWithMedia;

trait HasPolymorphicMedia
{
    use InteractsWithMedia;

    /**
     * Define the polymorphic media relationship with explicit string key casting.
     * Prevents PostgreSQL strict-typing error "operator does not exist: character varying = integer"
     * when media.model_id column is VARCHAR and the model has an integer primary key.
     */
    public function media(): MorphMany
    {
        $instance = $this->newRelatedInstance($this->getMediaModel());

        [$type, $id] = $this->getMorphs('model', null, null);

        $localKey = $this->getKeyName();

        return new PolymorphicStringMorphMany(
            $instance->newQuery(),
            $this,
            $instance->qualifyColumn($type),
            $instance->qualifyColumn($id),
            $localKey
        );
    }
}
