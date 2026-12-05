<?php

declare(strict_types=1);

namespace App\Platform\Iam;

use App\Models\Iam\IamPermissionGroupItem;
use App\Models\Permission as AppPermission;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class IamPermissionGroup extends Model
{
    protected $table = 'iam_permission_groups';

    protected $fillable = [
        'parent_id',
        'name',
        'slug',
        'display_name',
        'description',
        'icon',
        'color',
        'sort_order',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model): void {
            if (empty($model->slug) && ! empty($model->name)) {
                $model->slug = Str::slug($model->name);
            }
        });
    }

    public function items(): HasMany
    {
        return $this->hasMany(IamPermissionGroupItem::class, 'group_id');
    }

    public function permissions(): HasMany
    {
        return $this->hasMany(AppPermission::class, 'group_id');
    }
}
