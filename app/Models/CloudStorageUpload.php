<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CloudStorageUpload extends Model
{
    protected $table = 'cloud_storage_uploads';

    protected $fillable = [
        'connection_id',
        'subject_type',
        'subject_id',
        'local_path',
        'remote_path',
        'size_bytes',
        'sha256_checksum',
        'status',
        'error_message',
        'completed_at',
    ];

    protected $casts = [
        'size_bytes' => 'integer',
        'completed_at' => 'datetime',
    ];

    public function connection(): BelongsTo
    {
        return $this->belongsTo(CloudStorageConnection::class, 'connection_id');
    }
}
