<?php

declare(strict_types=1);

namespace App\Extensions\DynamicForms\Models;

use App\Models\DinamisForm\Form;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FormVersion extends Model
{
    protected $table = 'form_versions';

    protected $fillable = [
        'form_id',
        'version_number',
        'schema_snapshot',
        'published_by',
        'published_at',
    ];

    protected $casts = [
        'form_id' => 'integer',
        'version_number' => 'integer',
        'schema_snapshot' => 'array',
        'published_by' => 'integer',
        'published_at' => 'datetime',
    ];

    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class, 'form_id');
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(FormSubmission::class, 'form_version_id');
    }
}
