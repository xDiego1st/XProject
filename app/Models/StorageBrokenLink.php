<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StorageBrokenLink extends Model
{
    protected $table = 'storage_broken_links';

    protected $fillable = [
        'scan_id',
        'target_table',
        'target_column',
        'record_id',
        'missing_file_path',
        'resolution_status',
    ];

    public function scanHistory(): BelongsTo
    {
        return $this->belongsTo(StorageScanHistory::class, 'scan_id');
    }
}
