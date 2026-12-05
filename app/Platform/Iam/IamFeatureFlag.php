<?php

declare(strict_types=1);

namespace App\Platform\Iam;

use App\Models\Iam\IamFeatureFlagTarget;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IamFeatureFlag extends Model
{
    protected $table = 'iam_feature_flags';

    protected $fillable = [
        'key',
        'display_name',
        'description',
        'is_enabled',
        'rollout_percentage',
        'conditions',
        'starts_at',
        'ends_at',
        'category',
        'metadata',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'rollout_percentage' => 'integer',
        'conditions' => 'array',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'metadata' => 'array',
    ];

    protected static function booted(): void
    {
        static::saved(function (): void {
            IamCacheManager::invalidateFeatureFlags();
        });

        static::deleted(function (): void {
            IamCacheManager::invalidateFeatureFlags();
        });
    }

    public function targets(): HasMany
    {
        return $this->hasMany(IamFeatureFlagTarget::class, 'feature_flag_id');
    }
}
