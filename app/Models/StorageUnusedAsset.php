<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class StorageUnusedAsset extends Model
{
    protected $table = 'storage_unused_assets';

    protected $fillable = [
        'filename',
        'relative_path',
        'full_path',
        'directory_group',
        'extension',
        'size_bytes',
        'file_hash',
        'mime_type',
        'status',
        'quarantined_path',
        'last_scanned_at',
    ];

    protected $casts = [
        'size_bytes' => 'integer',
        'last_scanned_at' => 'datetime',
    ];

    public function scopeDetected(Builder $query): Builder
    {
        return $query->where('status', 'detected');
    }

    public function scopeQuarantined(Builder $query): Builder
    {
        return $query->where('status', 'quarantined');
    }

    public function scopeWhitelisted(Builder $query): Builder
    {
        return $query->where('status', 'whitelisted');
    }

    public function getFormattedSizeAttribute(): string
    {
        $bytes = $this->size_bytes;
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= (1 << (10 * $pow));

        return round($bytes, 2).' '.$units[$pow];
    }

    public function getPreviewUrlAttribute(): ?string
    {
        if (str_starts_with($this->relative_path, 'public/')) {
            return asset(substr($this->relative_path, 7));
        }

        if (str_starts_with($this->relative_path, 'storage/app/public/')) {
            return asset('storage/'.substr($this->relative_path, 19));
        }

        return null;
    }
}
