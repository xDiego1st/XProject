<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StorageScanHistory extends Model
{
    use HasUuids;

    protected $table = 'storage_scan_histories';

    protected $fillable = [
        'scan_type',
        'total_files_scanned',
        'total_bytes_scanned',
        'orphaned_files_count',
        'orphaned_bytes_count',
        'broken_links_count',
        'duplicates_count',
        'duplicates_bytes_count',
        'duration_seconds',
        'initiated_by',
        'status',
        'error_message',
        'scan_summary',
    ];

    protected $casts = [
        'scan_summary' => 'array',
        'total_files_scanned' => 'integer',
        'total_bytes_scanned' => 'integer',
        'orphaned_files_count' => 'integer',
        'orphaned_bytes_count' => 'integer',
        'broken_links_count' => 'integer',
        'duplicates_count' => 'integer',
        'duplicates_bytes_count' => 'integer',
        'duration_seconds' => 'float',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'initiated_by');
    }

    public function orphanedFiles(): HasMany
    {
        return $this->hasMany(StorageOrphanedFile::class, 'scan_id');
    }

    public function brokenLinks(): HasMany
    {
        return $this->hasMany(StorageBrokenLink::class, 'scan_id');
    }
}
