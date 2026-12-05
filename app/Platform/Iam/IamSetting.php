<?php

declare(strict_types=1);

namespace App\Platform\Iam;

use App\Platform\Security\SecurityPolicyEnforcer;
use Illuminate\Database\Eloquent\Model;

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
            SecurityPolicyEnforcer::invalidateCache();

            if (str_starts_with((string) $setting->key, 'ttd.') || str_starts_with((string) $setting->key, 'iam.')) {
                IamCacheManager::invalidateAll();
            }
        });

        static::deleted(function (self $setting): void {
            SecurityPolicyEnforcer::invalidateCache();

            if (str_starts_with((string) $setting->key, 'ttd.') || str_starts_with((string) $setting->key, 'iam.')) {
                IamCacheManager::invalidateAll();
            }
        });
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
        $setting = static::where('key', $key)->first();
        if (! $setting) {
            return $default;
        }

        return $setting->typed_value ?? $setting->value ?? $default;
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
