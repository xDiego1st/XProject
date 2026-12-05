<?php

declare(strict_types=1);

namespace App\Extensions\ImportExport\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class ImportMappingProfile extends Model
{
    use SoftDeletes;

    protected $table = 'import_mapping_profiles';

    protected $fillable = [
        'name',
        'adapter_key',
        'description',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(ImportMappingProfileVersion::class, 'profile_id')->orderByDesc('version_number');
    }

    public function latestVersion(): HasOne
    {
        return $this->hasOne(ImportMappingProfileVersion::class, 'profile_id')->latestOfMany('version_number');
    }
}
