<?php

declare(strict_types=1);

namespace App\Platform\Iam;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission as SpatiePermission;

class IamUserOverride extends Model
{
    use SoftDeletes;

    protected $table = 'iam_user_overrides';

    protected $fillable = [
        'user_id',
        'permission_id',
        'effect',
        'type',
        'reason',
        'granted_by',
        'approved_by',
        'expires_at',
        'is_active',
        'metadata',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'is_active' => 'boolean',
        'metadata' => 'array',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $override): void {
            if (empty($override->granted_by)) {
                $override->granted_by = auth()->id() ?? $override->user_id;
            }
        });

        static::saved(function (self $override): void {
            if ($override->user_id !== null) {
                IamCacheManager::invalidateUser($override->user_id);
            }
        });

        static::deleted(function (self $override): void {
            if ($override->user_id !== null) {
                IamCacheManager::invalidateUser($override->user_id);
            }
        });
    }

    protected static function hasLegacyTypeColumn(): bool
    {
        static $cached = null;
        if ($cached === null) {
            $cached = Schema::hasTable('iam_user_overrides') && Schema::hasColumn('iam_user_overrides', 'type');
        }

        return $cached;
    }

    public function getTypeAttribute(): string
    {
        return (string) ($this->attributes['effect'] ?? $this->attributes['type'] ?? 'allow');
    }

    public function setTypeAttribute(?string $value): void
    {
        $normalized = $value ?? 'allow';
        $this->attributes['effect'] = $normalized;
        if (static::hasLegacyTypeColumn()) {
            $this->attributes['type'] = $normalized;
        }
    }

    public function setEffectAttribute(?string $value): void
    {
        $normalized = $value ?? 'allow';
        $this->attributes['effect'] = $normalized;
        if (static::hasLegacyTypeColumn()) {
            $this->attributes['type'] = $normalized;
        }
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function permission(): BelongsTo
    {
        return $this->belongsTo(SpatiePermission::class);
    }

    public function grantedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'granted_by');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'granted_by');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(function (Builder $q): void {
                $q->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            });
    }

    public function scopeAllows(Builder $query): Builder
    {
        return $query->where('effect', 'allow');
    }

    public function scopeDenies(Builder $query): Builder
    {
        return $query->where('effect', 'deny');
    }
}
