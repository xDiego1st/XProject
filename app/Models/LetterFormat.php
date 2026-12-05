<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LetterFormat extends Model
{
    use Auditable;
    use HasFactory;

    protected $table = 'letter_formats';

    protected $fillable = [
        'name',
        'code',
        'pattern',
        'default_prefix',
        'padding_length',
        'reset_frequency',
        'current_sequence',
        'last_reset_at',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'padding_length' => 'integer',
        'current_sequence' => 'integer',
        'last_reset_at' => 'date',
        'is_active' => 'boolean',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
