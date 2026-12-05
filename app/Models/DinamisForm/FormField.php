<?php

declare(strict_types=1);

namespace App\Models\DinamisForm;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class FormField extends Model
{
    protected $fillable = [
        'form_section_id',
        'parent_field_id',
        'field_uuid',
        'field_key',
        'field_type',
        'input_name',
        'input_type',
        'input_desc',
        'placeholder',
        'rules',
        'is_repeatable',
        'min_rows',
        'max_rows',
        'is_searchable',
        'is_sensitive',
        'options',
        'layout_config',
        'custom_conditions',
        'action_buttons',
        'depends_on',
        'ordering',
    ];

    protected $hidden = ['created_at', 'updated_at'];

    protected $casts = [
        'is_searchable' => 'boolean',
        'is_sensitive' => 'boolean',
        'is_repeatable' => 'boolean',
        'min_rows' => 'integer',
        'max_rows' => 'integer',
        'ordering' => 'integer',
        'options' => 'array',
        'layout_config' => 'array',
        'custom_conditions' => 'array',
        'action_buttons' => 'array',
    ];

    protected $appends = ['minlength', 'maxlength', 'max_files'];

    protected static function booted(): void
    {
        static::creating(function (self $field): void {
            if (empty($field->field_uuid)) {
                $field->field_uuid = (string) Str::uuid();
            }
        });
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(FormSection::class, 'form_section_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_field_id');
    }

    public function children(): HasMany
    {
        return $this
            ->hasMany(self::class, 'parent_field_id')
            ->orderBy('ordering');
    }

    public function childrenRecursive(): HasMany
    {
        return $this->children()->with('childrenRecursive');
    }

    public function setRulesAttribute(mixed $value): void
    {
        if ($value === null) {
            $this->attributes['rules'] = null;

            return;
        }

        $this->attributes['rules'] = is_array($value)
            ? implode('|', $value)
            : (string) $value;
    }

    public function getMinlengthAttribute(): ?string
    {
        $rulesArr = explode('|', (string) $this->rules);
        foreach ($rulesArr as $rule) {
            if (str_starts_with($rule, 'digits:')) {
                return explode(':', $rule)[1] ?? null;
            } elseif (str_starts_with($rule, 'digits_between:')) {
                return explode(',', explode(':', $rule)[1] ?? '')[0] ?? null;
            } elseif (str_starts_with($rule, 'min:') && in_array('string', $rulesArr, true)) {
                return explode(':', $rule)[1] ?? null;
            }
        }

        return null;
    }

    public function getMaxlengthAttribute(): ?string
    {
        $rulesArr = explode('|', (string) $this->rules);
        foreach ($rulesArr as $rule) {
            if (str_starts_with($rule, 'digits:')) {
                return explode(':', $rule)[1] ?? null;
            } elseif (str_starts_with($rule, 'digits_between:')) {
                return explode(',', explode(':', $rule)[1] ?? '')[1] ?? null;
            } elseif (str_starts_with($rule, 'max:') && in_array('string', $rulesArr, true)) {
                return explode(':', $rule)[1] ?? null;
            }
        }

        return null;
    }

    public function getMaxFilesAttribute(): int
    {
        if (! empty($this->layout_config['max_files'])) {
            return (int) $this->layout_config['max_files'];
        }

        if (! empty($this->max_rows)) {
            return (int) $this->max_rows;
        }

        $rulesArr = explode('|', (string) $this->rules);
        foreach ($rulesArr as $rule) {
            if (str_starts_with($rule, 'max_files:')) {
                return (int) (explode(':', $rule)[1] ?? 1);
            }
        }

        return 1;
    }
}
