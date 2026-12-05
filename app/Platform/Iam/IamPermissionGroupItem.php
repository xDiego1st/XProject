<?php

declare(strict_types=1);

namespace App\Platform\Iam;

use App\Models\Iam\IamPermissionGroup;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Permission\Models\Permission as SpatiePermission;

class IamPermissionGroupItem extends Model
{
    protected $table = 'iam_permission_group_items';

    public $timestamps = false;

    protected $fillable = [
        'group_id',
        'permission_id',
        'sort_order',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function group(): BelongsTo
    {
        return $this->belongsTo(IamPermissionGroup::class, 'group_id');
    }

    public function permission(): BelongsTo
    {
        return $this->belongsTo(SpatiePermission::class, 'permission_id');
    }
}
