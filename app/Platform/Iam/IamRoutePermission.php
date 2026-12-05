<?php

declare(strict_types=1);

namespace App\Platform\Iam;

use App\Models\Iam\IamFeatureFlag;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Permission\Models\Permission as SpatiePermission;

class IamRoutePermission extends Model
{
    protected $table = 'iam_route_permissions';

    protected $fillable = [
        'route_name',
        'route_path',
        'http_method',
        'permission_id',
        'feature_flag_id',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saved(function (): void {
            IamCacheManager::invalidateAll();
        });

        static::deleted(function (): void {
            IamCacheManager::invalidateAll();
        });
    }

    public function permission(): BelongsTo
    {
        return $this->belongsTo(SpatiePermission::class, 'permission_id');
    }

    public function featureFlag(): BelongsTo
    {
        return $this->belongsTo(IamFeatureFlag::class, 'feature_flag_id');
    }
}
