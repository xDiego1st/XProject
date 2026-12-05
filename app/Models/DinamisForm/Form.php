<?php

declare(strict_types=1);

namespace App\Models\DinamisForm;

use App\Extensions\DynamicForms\Models\FormSubmission;
use App\Extensions\DynamicForms\Models\FormVersion;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;

class Form extends Model
{
    use HasFactory;
    use SoftDeletes;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_ARCHIVED = 'archived';

    protected $fillable = [
        'name',
        'slug',
        'description',
        'status',
        'is_active',
        'current_published_version_id',
        'created_by',
        'updated_by',
    ];

    protected $hidden = ['created_at', 'updated_at'];

    protected $casts = [
        'is_active' => 'boolean',
        'current_published_version_id' => 'integer',
        'created_by' => 'integer',
        'updated_by' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saved(function (self $form): void {
            Cache::forget('sidebar_dynamic_forms');
            Cache::forget("form_schema:{$form->id}");
        });

        static::deleted(function (self $form): void {
            Cache::forget('sidebar_dynamic_forms');
            Cache::forget("form_schema:{$form->id}");
        });
    }

    public function sections(): HasMany
    {
        return $this->hasMany(FormSection::class)->orderBy('ordering');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(FormAnswer::class, 'form_id');
    }

    public function statuses(): HasMany
    {
        return $this->hasMany(FormStatus::class, 'form_id')->orderBy('order');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(FormVersion::class, 'form_id')->orderByDesc('version_number');
    }

    public function publishedVersion(): BelongsTo
    {
        return $this->belongsTo(FormVersion::class, 'current_published_version_id');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(FormSubmission::class, 'form_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function getTitleAttribute(): ?string
    {
        return $this->name;
    }

    /**
     * Cache schema formulir untuk efisiensi.
     *
     * @return array<int, array<string, mixed>>
     */
    public function cachedSchema(): array
    {
        return Cache::remember(
            "form_schema:{$this->id}",
            3600,
            fn (): array => $this
                ->sections()
                ->with(['fields' => fn ($q) => $q->orderBy('ordering')])
                ->orderBy('ordering')
                ->get()
                ->toArray()
        );
    }
}
