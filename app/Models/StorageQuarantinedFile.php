<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StorageQuarantinedFile extends Model
{
    protected $table = 'storage_quarantined_files';

    protected $fillable = [
        'original_path',
        'quarantine_path',
        'file_name',
        'file_size',
        'file_hash_sha256',
        'quarantined_by',
        'expires_at',
        'restored_at',
        'purged_at',
        'status',
    ];

    protected $casts = [
        'file_size' => 'integer',
        'expires_at' => 'datetime',
        'restored_at' => 'datetime',
        'purged_at' => 'datetime',
    ];

    public function quarantinedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'quarantined_by');
    }

    public function getFormattedSizeAttribute(): string
    {
        $bytes = max((int) $this->file_size, 0);
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $pow = $bytes > 0 ? (int) floor(log($bytes) / log(1024)) : 0;
        $pow = min($pow, count($units) - 1);
        $bytes /= (1 << (10 * $pow));

        return round($bytes, 2).' '.$units[$pow];
    }

    public function getIsExpiredAttribute(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }
}
