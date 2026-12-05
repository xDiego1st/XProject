<?php

declare(strict_types=1);

namespace App\Platform\Iam;

use App\Models\Role as AppRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IamRoleMenuPermission extends Model
{
    protected $table = 'iam_role_menu_permissions';

    protected $fillable = [
        'role_id',
        'menu_key',
        'route_name',
        'is_visible',
        'can_access',
        'updated_by',
    ];

    protected $casts = [
        'is_visible' => 'boolean',
        'can_access' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saved(function (self $perm): void {
            IamCacheManager::invalidateMenus();
            if ($perm->role_id !== null) {
                SidebarMenuRegistry::flushRoleIdCache((int) $perm->role_id);
            }
        });

        static::deleted(function (self $perm): void {
            IamCacheManager::invalidateMenus();
            if ($perm->role_id !== null) {
                SidebarMenuRegistry::flushRoleIdCache((int) $perm->role_id);
            }
        });
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(AppRole::class, 'role_id');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
