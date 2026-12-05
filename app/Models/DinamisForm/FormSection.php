<?php

declare(strict_types=1);

namespace App\Models\DinamisForm;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FormSection extends Model
{
    protected $fillable = [
        'form_id',
        'title',
        'description',
        'custom_conditions',
        'ordering',
        'is_repeatable',
    ];

    protected $hidden = ['created_at', 'updated_at'];

    protected $casts = [
        'custom_conditions' => 'array',
        'is_repeatable' => 'boolean',
        'ordering' => 'integer',
    ];

    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class);
    }

    public function fields(): HasMany
    {
        return $this->hasMany(FormField::class)->orderBy('ordering');
    }

    public function rootFields(): HasMany
    {
        return $this->hasMany(FormField::class)
            ->whereNull('parent_field_id')
            ->orderBy('ordering');
    }
}
