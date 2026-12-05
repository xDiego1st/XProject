<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class StorageOrphanedFile extends Model
{
    protected $table = 'storage_orphaned_files';

    protected $fillable = [
        'scan_id',
        'file_path',
        'file_name',
        'file_extension',
        'mime_type',
        'file_size',
        'file_hash_sha256',
        'file_last_modified',
        'status',
    ];

    protected $casts = [
        'file_size' => 'integer',
        'file_last_modified' => 'datetime',
    ];

    public function scanHistory(): BelongsTo
    {
        return $this->belongsTo(StorageScanHistory::class, 'scan_id');
    }

    public function quarantinedFile(): HasOne
    {
        return $this->hasOne(StorageQuarantinedFile::class, 'orphaned_file_id');
    }

    public function getFormattedSizeAttribute(): string
    {
        $bytes = $this->file_size;
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= (1 << (10 * $pow));

        return round($bytes, 2).' '.$units[$pow];
    }
}
