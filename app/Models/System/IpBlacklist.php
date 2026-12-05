<?php

namespace App\Models\System;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class IpBlacklist extends Model
{
    use HasFactory;

    protected $fillable = [
        'ip_address',
        'reason',
        'source',
        'strikes',
        'is_permanent',
        'expires_at',
        'metadata',
        'created_by',
        // Legacy compatibility
        'blocked_until',
        'strike_count',
        'last_strike_at',
        'incident_id',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'strikes' => 'integer',
        'is_permanent' => 'boolean',
        'metadata' => 'array',
        'blocked_until' => 'datetime',
        'last_strike_at' => 'datetime',
        'strike_count' => 'integer',
    ];

    protected static function hasLegacyColumns(): bool
    {
        static $cached = null;
        if ($cached === null) {
            $cached = Schema::hasTable('ip_blacklists') && Schema::hasColumn('ip_blacklists', 'blocked_until');
        }

        return $cached;
    }

    public function getBlockedUntilAttribute($value)
    {
        return $this->expires_at ?? ($value ? $this->asDateTime($value) : null);
    }

    public function setBlockedUntilAttribute($value): void
    {
        $this->attributes['expires_at'] = $value;
        if (static::hasLegacyColumns()) {
            $this->attributes['blocked_until'] = $value;
        }
    }

    public function getStrikeCountAttribute($value): int
    {
        return (int) ($this->attributes['strikes'] ?? $value ?? 1);
    }

    public function setStrikeCountAttribute($value): void
    {
        $this->attributes['strikes'] = (int) $value;
        if (static::hasLegacyColumns()) {
            $this->attributes['strike_count'] = (int) $value;
        }
    }

    public function getIncidentIdAttribute($value): ?string
    {
        if (! empty($value)) {
            return $value;
        }

        $meta = $this->metadata ?? [];

        return $meta['incident_id'] ?? null;
    }

    public function setIncidentIdAttribute(?string $value): void
    {
        if (static::hasLegacyColumns()) {
            $this->attributes['incident_id'] = $value;
        }
        $meta = $this->metadata ?? [];
        if ($value !== null) {
            $meta['incident_id'] = $value;
            $this->metadata = $meta;
        }
    }

    public function setLastStrikeAtAttribute($value): void
    {
        if (static::hasLegacyColumns()) {
            $this->attributes['last_strike_at'] = $value;
        }
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isCurrentlyBlocked(): bool
    {
        $expiresAt = $this->expires_at ?? $this->blocked_until;
        if ($this->is_permanent || is_null($expiresAt)) {
            return true;
        }

        return $expiresAt->isFuture();
    }

    public function remainingSeconds(): int
    {
        $expiresAt = $this->expires_at ?? $this->blocked_until;
        if ($this->is_permanent || is_null($expiresAt)) {
            return -1;
        }

        return max(0, now()->diffInSeconds($expiresAt, false));
    }
}
