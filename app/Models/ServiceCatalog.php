<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\DinamisForm\Form;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

class ServiceCatalog extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'service_catalogs';

    protected $fillable = [
        'parent_id',
        'form_id',
        'name',
        'type',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'parent_id' => 'integer',
        'form_id' => 'integer',
        'is_active' => 'boolean',
        'created_by' => 'integer',
        'updated_by' => 'integer',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('id');
    }

    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class, 'form_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function getEffectiveFormAttribute(): ?Form
    {
        if ($this->form_id && $this->form) {
            return $this->form;
        }

        if ($this->parent_id && $this->parent) {
            return $this->parent->effective_form;
        }

        return null;
    }

    public function getEffectiveStatusesAttribute(): Collection
    {
        $form = $this->effective_form;
        if ($form) {
            if ($form->relationLoaded('statuses')) {
                return $form->statuses ?? collect();
            }

            return $form->statuses()->get() ?? collect();
        }

        return collect();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getEffectiveFormSchemaAttribute(): array
    {
        $form = $this->effective_form;
        if (! $form) {
            return [];
        }

        $schema = [];
        $sections = $form->sections()
            ->with(['fields' => fn ($q) => $q->orderBy('ordering')])
            ->orderBy('ordering')
            ->get();

        foreach ($sections as $section) {
            foreach ($section->fields as $field) {
                $type = $field->input_type ?? $field->field_type ?? 'text';
                if ($type === 'select') {
                    $type = 'select2';
                }

                $layoutConfig = $field->layout_config ?? [];
                if (is_string($layoutConfig)) {
                    $layoutConfig = json_decode($layoutConfig, true) ?: [];
                }

                $schema[] = [
                    'field_uuid' => $field->field_uuid ?? null,
                    'name' => $field->field_key ?? $field->name ?? '',
                    'label' => $field->input_name ?? $field->label ?? $field->field_key ?? '',
                    'type' => $type,
                    'desc' => $field->input_desc ?? '',
                    'required' => str_contains((string) ($field->rules ?? ''), 'required'),
                    'options' => $field->options ?? [],
                    'section' => $section->title ?? $section->name ?? 'Informasi Layanan',
                    'class' => $layoutConfig['class'] ?? 'col-md-12 mb-3',
                ];
            }
        }

        return $schema;
    }
}
