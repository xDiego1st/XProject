<?php

declare(strict_types=1);

namespace App\Platform\System\Backup;

use App\Models\CloudStorageConnection;
use App\Models\User;
use Database\Factories\BackupFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class Backup extends Model
{
    /** @use HasFactory<BackupFactory> */
    use HasFactory;

    use SoftDeletes;

    protected static function newFactory(): BackupFactory
    {
        return BackupFactory::new();
    }

    protected $table = 'backups';

    protected $guarded = ['id'];

    protected $casts = [
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'retention_until' => 'date',
        'tables_included' => 'array',
        'metadata' => 'array',
        'is_encrypted' => 'boolean',
        'size_bytes' => 'integer',
        'duration_seconds' => 'integer',
    ];

    protected static function hasLegacyColumn(string $column): bool
    {
        static $cache = [];
        if (! array_key_exists($column, $cache)) {
            $cache[$column] = Schema::hasTable('backups') && Schema::hasColumn('backups', $column);
        }

        return $cache[$column];
    }

    public function getTypeAttribute(): string
    {
        return (string) ($this->attributes['backup_type'] ?? $this->attributes['type'] ?? 'database');
    }

    public function setTypeAttribute(?string $value): void
    {
        $resolved = $value ?? 'database';
        $this->attributes['backup_type'] = $resolved;
        if (static::hasLegacyColumn('type')) {
            $this->attributes['type'] = $resolved;
        }
    }

    public function getChecksumAttribute(): ?string
    {
        return $this->attributes['sha256_checksum'] ?? $this->attributes['checksum'] ?? null;
    }

    public function setChecksumAttribute(?string $value): void
    {
        $this->attributes['sha256_checksum'] = $value;
        if (static::hasLegacyColumn('checksum')) {
            $this->attributes['checksum'] = $value;
        }
    }

    public function computeArchiveSha256(): ?string
    {
        if (! $this->disk || ! $this->path) {
            return null;
        }

        $disk = Storage::disk($this->disk);
        if (! $disk->exists($this->path)) {
            return null;
        }

        $stream = $disk->readStream($this->path);
        if (! is_resource($stream)) {
            return null;
        }

        try {
            $ctx = hash_init('sha256');
            hash_update_stream($ctx, $stream);

            return hash_final($ctx);
        } finally {
            fclose($stream);
        }
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function cloudConnection(): BelongsTo
    {
        return $this->belongsTo(CloudStorageConnection::class, 'cloud_connection_id');
    }
}
