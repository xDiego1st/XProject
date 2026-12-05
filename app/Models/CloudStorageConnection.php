<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CloudStorageConnection extends Model
{
    protected $table = 'cloud_storage_connections';

    protected $fillable = [
        'name',
        'driver',
        'is_default',
        'is_active',
        'credentials_encrypted',
        'root_folder',
        'token_expires_at',
        'health_status',
        'last_checked_at',
        'created_by',
        'updated_by',
    ];

    protected $hidden = [
        'credentials_encrypted',
    ];

    protected $casts = [
        'is_default' => 'boolean',
        'is_active' => 'boolean',
        'credentials_encrypted' => 'encrypted:array',
        'token_expires_at' => 'datetime',
        'last_checked_at' => 'datetime',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function uploads(): HasMany
    {
        return $this->hasMany(CloudStorageUpload::class, 'connection_id');
    }

    public function hasStoredSecret(string $key): bool
    {
        $credentials = is_array($this->credentials_encrypted) ? $this->credentials_encrypted : [];

        return ! empty($credentials[$key]);
    }

    /**
     * @return array<string, mixed>
     */
    public function getUploadSettingsAttribute(): array
    {
        $credentials = is_array($this->credentials_encrypted) ? $this->credentials_encrypted : [];

        return is_array($credentials['settings'] ?? null) ? $credentials['settings'] : [];
    }

    public function getDriverLabelAttribute(): string
    {
        return match (strtolower((string) $this->driver)) {
            'local', 'private', 'public' => 'Local Storage',
            's3', 's3_compatible', 'minio', 'r2', 'spaces' => 'S3-Compatible',
            'gdrive', 'google_drive' => 'Google Drive',
            default => strtoupper((string) $this->driver),
        };
    }
}
