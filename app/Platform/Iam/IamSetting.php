<?php

declare(strict_types=1);

namespace App\Platform\Iam;

use App\Platform\Security\SecurityPolicyEnforcer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class IamSetting extends Model
{
    protected $table = 'iam_settings';

    protected $fillable = [
        'key',
        'value',
        'type',
        'group',
        'display_name',
        'description',
        'is_public',
        'updated_by',
    ];

    protected $casts = [
        'is_public' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saved(function (self $setting): void {
            static::forgetCache((string) $setting->key);
            SecurityPolicyEnforcer::invalidateCache();

            if (str_starts_with((string) $setting->key, 'ttd.') || str_starts_with((string) $setting->key, 'iam.')) {
                IamCacheManager::invalidateAll();
            }
        });

        static::deleted(function (self $setting): void {
            static::forgetCache((string) $setting->key);
            SecurityPolicyEnforcer::invalidateCache();

            if (str_starts_with((string) $setting->key, 'ttd.') || str_starts_with((string) $setting->key, 'iam.')) {
                IamCacheManager::invalidateAll();
            }
        });
    }

    public static function cacheKeyFor(string $key): string
    {
        return 'iam:setting:v1:'.$key;
    }

    public static function forgetCache(string $key): void
    {
        try {
            Cache::forget(static::cacheKeyFor($key));
        } catch (\Throwable) {
        }
    }

    public function getTypedValueAttribute(): mixed
    {
        return match ($this->type) {
            'boolean' => filter_var($this->value, FILTER_VALIDATE_BOOLEAN),
            'integer' => (int) $this->value,
            'float' => (float) $this->value,
            'json' => json_decode((string) $this->value, true),
            default => $this->value,
        };
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $resolver = static function () use ($key): array {
            $setting = static::where('key', $key)->first();
            if (! $setting) {
                return ['found' => false, 'value' => null];
            }

            return [
                'found' => true,
                'value' => $setting->typed_value ?? $setting->value,
            ];
        };

        try {
            /** @var array{found: bool, value: mixed} $cached */
            $cached = Cache::remember(static::cacheKeyFor($key), 300, $resolver);
        } catch (\Throwable) {
            $cached = $resolver();
        }

        if (! ($cached['found'] ?? false)) {
            return $default;
        }

        return $cached['value'] ?? $default;
    }

    public static function set(string $key, mixed $value, string $type = 'string', string $group = 'general'): self
    {
        $encodedValue = is_array($value) ? (string) json_encode($value) : (string) $value;

        return static::updateOrCreate(
            ['key' => $key],
            [
                'value' => $encodedValue,
                'type' => is_array($value) ? 'json' : $type,
                'group' => $group,
            ]
        );
    }
}
