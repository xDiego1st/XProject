<?php

declare(strict_types=1);

namespace App\Platform\Iam;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Permission\Models\Role as SpatieRole;

class IamRoleMetadata extends Model
{
    protected $table = 'iam_role_metadata';

    protected $fillable = [
        'role_id',
        'display_name',
        'description',
        'level',
        'is_system',
        'is_template',
        'color',
        'icon',
        'metadata',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'is_system' => 'boolean',
        'is_template' => 'boolean',
        'metadata' => 'array',
    ];

    public function role(): BelongsTo
    {
        return $this->belongsTo(SpatieRole::class, 'role_id');
    }
}
