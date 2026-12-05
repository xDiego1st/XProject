<?php

declare(strict_types=1);

namespace App\Extensions\ImportExport\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportMappingProfileVersion extends Model
{
    protected $table = 'import_mapping_profile_versions';

    protected $fillable = [
        'profile_id',
        'version_number',
        'mappings',
        'options',
        'created_by',
    ];

    protected $casts = [
        'version_number' => 'integer',
        'mappings' => 'array',
        'options' => 'array',
    ];

    public function profile(): BelongsTo
    {
        return $this->belongsTo(ImportMappingProfile::class, 'profile_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
