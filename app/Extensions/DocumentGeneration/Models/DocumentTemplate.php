<?php

declare(strict_types=1);

namespace App\Extensions\DocumentGeneration\Models;

use App\Models\User;
use App\Platform\Audit\AuditableModel;
use App\Platform\Auth\Support\HtmlNoticeSanitizer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class DocumentTemplate extends Model
{
    use AuditableModel;
    use SoftDeletes;

    protected $table = 'document_templates';

    protected $fillable = [
        'code',
        'name',
        'letter_format_code',
        'body_html',
        'variables',
        'include_signature',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'variables' => 'array',
            'include_signature' => 'boolean',
            'is_active' => 'boolean',
            'created_by' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(static function (self $model): void {
            $model->body_html = HtmlNoticeSanitizer::sanitize((string) $model->body_html);
        });
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(GeneratedDocument::class, 'document_template_id');
    }
}
