<?php

declare(strict_types=1);

namespace App\Platform\Iam;

use App\Models\Iam\IamFeatureFlag;
use App\Models\Role as AppRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IamFeatureFlagTarget extends Model
{
    protected $table = 'iam_feature_flag_targets';

    protected $fillable = [
        'feature_flag_id',
        'target_type',
        'target_id',
        'is_enabled',
        'reason',
        'created_by',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saved(function (self $target): void {
            if ($target->target_type === 'user' && $target->target_id !== null) {
                IamCacheManager::invalidateUser($target->target_id);
            }
            IamCacheManager::invalidateFeatureFlags();
        });

        static::deleted(function (self $target): void {
            if ($target->target_type === 'user' && $target->target_id !== null) {
                IamCacheManager::invalidateUser($target->target_id);
            }
            IamCacheManager::invalidateFeatureFlags();
        });
    }

    public function featureFlag(): BelongsTo
    {
        return $this->belongsTo(IamFeatureFlag::class, 'feature_flag_id');
    }

    public function getTargetNameAttribute(): string
    {
        if ($this->target_type === 'role') {
            return AppRole::find($this->target_id)?->name ?? "Role #{$this->target_id}";
        }

        $user = User::find($this->target_id);

        return $user ? "{$user->name} ({$user->email})" : "User #{$this->target_id}";
    }
}
