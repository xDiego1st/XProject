<?php

declare(strict_types=1);

namespace App\Models;

use App\Platform\Security\UrlSafetyValidator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

class Notification extends Model
{
    use HasFactory;

    protected $table = 'notifications';

    protected $fillable = [
        'user_id',
        'type',
        'target_roles',
        'user_ids',
        'category',
        'title',
        'body',
        'action_url',
        'is_read',
        'read_at',
        // Legacy compatibility
        'url',
        'keterangan',
    ];

    protected $casts = [
        'user_ids' => 'array',
        'target_roles' => 'array',
        'is_read' => 'boolean',
        'read_at' => 'datetime',
    ];

    protected static function hasLegacyColumns(): bool
    {
        static $cached = null;
        if ($cached === null) {
            $cached = Schema::hasTable('notifications') && Schema::hasColumn('notifications', 'keterangan');
        }

        return $cached;
    }

    /**
     * FR-NOT-004 / NFR-SEC-008: Resolve a safe internal redirect URL.
     * Allows internal relative paths ('/...') or same-host URLs, and rejects
     * external hosts, protocol-relative URLs ('//evil.com'), 'javascript:', and 'data:'.
     */
    public static function resolveSafeRedirectUrl(?string $url, string $fallback = '/dashboard'): string
    {
        if ($url === null) {
            return '#';
        }

        $trimmed = trim($url);
        if ($trimmed === '' || $trimmed === '#') {
            return '#';
        }

        if (! UrlSafetyValidator::isInternalSafeUrl($trimmed)) {
            return $fallback;
        }

        if (str_starts_with($trimmed, '/')) {
            return $trimmed;
        }

        $parts = parse_url($trimmed);
        if (! is_array($parts)) {
            return $fallback;
        }

        $path = (string) ($parts['path'] ?? '/');
        if ($path === '' || ! str_starts_with($path, '/')) {
            $path = '/'.ltrim($path, '/');
        }

        $query = isset($parts['query']) && $parts['query'] !== '' ? '?'.$parts['query'] : '';
        $fragment = isset($parts['fragment']) && $parts['fragment'] !== '' ? '#'.$parts['fragment'] : '';

        return $path.$query.$fragment;
    }

    public function getKeteranganAttribute(): ?string
    {
        return $this->attributes['body'] ?? $this->attributes['keterangan'] ?? null;
    }

    public function setKeteranganAttribute(?string $value): void
    {
        $this->attributes['body'] = $value;
        if (static::hasLegacyColumns()) {
            $this->attributes['keterangan'] = $value;
        }
    }

    public function getUrlAttribute(): ?string
    {
        return $this->attributes['action_url'] ?? $this->attributes['url'] ?? null;
    }

    public function setUrlAttribute(?string $value): void
    {
        $this->attributes['action_url'] = $value;
        if (static::hasLegacyColumns()) {
            $this->attributes['url'] = $value;
        }
    }

    public function reads(): HasMany
    {
        return $this->hasMany(
            NotificationUserRead::class,
            'notification_id',
            'id'
        );
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(NotificationDelivery::class, 'notification_id', 'id');
    }

    /**
     * Inbox scope supporting SUPER-ADMIN global ('all') vs personal ('personal') views.
     */
    public function scopeForInbox(Builder $query, User $user, string $scope = 'personal'): Builder
    {
        if ($scope === 'all' && $user->hasRole('SUPER-ADMIN')) {
            return $query;
        }

        return $query->visibleFor($user);
    }

    /**
     * Portable cross-DBMS visibility scope (PostgreSQL + SQLite + MySQL).
     */
    public function scopeVisibleFor(Builder $query, User $user): Builder
    {
        $roleNames = $user->roles->pluck('name')->filter()->values()->all();

        return $query->where(function (Builder $q) use ($user, $roleNames): void {
            $q
                ->where('type', 'all')
                ->orWhere('type', 'system')
                ->orWhere('user_id', $user->id)
                ->orWhereJsonContains('user_ids', (string) $user->id)
                ->orWhereJsonContains('user_ids', (int) $user->id);

            if ($roleNames !== []) {
                $q->orWhere(function (Builder $roleQ) use ($roleNames): void {
                    $roleQ->where('type', 'role')
                        ->where(function (Builder $matchQ) use ($roleNames): void {
                            foreach ($roleNames as $roleName) {
                                $matchQ->orWhereJsonContains('target_roles', $roleName);
                            }
                        });
                });
            }
        });
    }

    /**
     * @return array<int, string>
     */
    public function getUserNamesAttribute(): array
    {
        if ($this->type !== 'user' || ! $this->user_ids) {
            return [];
        }

        return User::whereIn('id', $this->user_ids)->pluck('name')->toArray();
    }
}
