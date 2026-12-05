<?php

declare(strict_types=1);

namespace App\Extensions\DocumentGeneration\Models;

use App\Models\User;
use App\Platform\Audit\AuditableModel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class GeneratedDocument extends Model
{
    use AuditableModel;
    use SoftDeletes;

    protected $table = 'generated_documents';

    protected $fillable = [
        'uuid',
        'document_template_id',
        'document_number',
        'title',
        'verification_hash',
        'storage_disk',
        'storage_path',
        'mime_type',
        'file_size_bytes',
        'payload',
        'signer_user_id',
        'generated_by',
        'generated_at',
    ];

    protected function casts(): array
    {
        return [
            'document_template_id' => 'integer',
            'file_size_bytes' => 'integer',
            'payload' => 'array',
            'signer_user_id' => 'integer',
            'generated_by' => 'integer',
            'generated_at' => 'datetime',
        ];
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(DocumentTemplate::class, 'document_template_id');
    }

    public function signer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'signer_user_id');
    }

    public function generator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }
}
