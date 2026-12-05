<?php

declare(strict_types=1);

namespace App\Extensions\ImportExport\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportMapping extends Model
{
    protected $table = 'import_mappings';

    protected $fillable = [
        'import_job_id',
        'source_column',
        'target_field',
        'transform_rules',
    ];

    protected $casts = [
        'transform_rules' => 'array',
    ];

    public function job(): BelongsTo
    {
        return $this->belongsTo(ImportJob::class, 'import_job_id');
    }
}
