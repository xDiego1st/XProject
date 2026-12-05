<?php

declare(strict_types=1);

namespace App\Platform\Settings;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WebSettings extends Model
{
    use HasFactory;

    protected $table = 'web_settings';

    protected $guarded = [];

    protected $fillable = [
        'key',
        'group',
        'value',
        'value_type',
        'is_public_safe',
        'updated_by',
        // Legacy staging column compatibility
        'name',
        'type',
        'data',
    ];

    protected $casts = [
        'is_public_safe' => 'boolean',
    ];

    public function getMorphClass(): string
    {
        return \App\Models\WebSettings::class;
    }

    protected static function booted(): void
    {
        static::saved(static function (self $setting): void {
            $key = $setting->key ?? $setting->name ?? null;
            static::flushSettingCache($key);
        });

        static::deleted(static function (self $setting): void {
            $key = $setting->key ?? $setting->name ?? null;
            static::flushSettingCache($key);
        });
    }

    public function getNameAttribute(): ?string
    {
        return $this->attributes['key'] ?? $this->attributes['name'] ?? null;
    }

    public function setNameAttribute(?string $value): void
    {
        $this->attributes['key'] = $value;
        if (static::repository()->hasLegacyColumns()) {
            $this->attributes['name'] = $value;
        }
    }

    public function getDataAttribute(): ?string
    {
        return $this->attributes['value'] ?? $this->attributes['data'] ?? null;
    }

    public function setDataAttribute(mixed $value): void
    {
        $stringValue = $value === null ? null : (string) $value;
        $this->attributes['value'] = $stringValue;
        if (static::repository()->hasLegacyColumns()) {
            $this->attributes['data'] = $stringValue;
        }
    }

    public function getTypeAttribute(): string
    {
        return $this->attributes['value_type'] ?? $this->attributes['type'] ?? 'string';
    }

    public function setTypeAttribute(?string $value): void
    {
        $this->attributes['value_type'] = match ($value) {
            'feature' => 'boolean',
            'link', 'value', null, '' => 'string',
            default => $value,
        };

        if (static::repository()->hasLegacyColumns()) {
            $this->attributes['type'] = in_array($value, ['link', 'feature', 'value'], true) ? $value : 'value';
        }
    }

    public static function repository(): TypedWebSettingsRepository
    {
        return app(TypedWebSettingsRepository::class);
    }

    public static function flushSettingCache(?string $key = null): void
    {
        static::repository()->forgetCache($key);
    }

    /**
     * @return array<string, mixed>
     */
    public static function allCached(): array
    {
        return static::repository()->all();
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return static::repository()->get($key, $default);
    }

    public static function bool(string $key, bool $default = false): bool
    {
        return static::repository()->bool($key, $default);
    }

    public static function int(string $key, int $default = 0): int
    {
        return static::repository()->int($key, $default);
    }

    /**
     * @param  array<mixed>  $default
     * @return array<mixed>
     */
    public static function json(string $key, array $default = []): array
    {
        return static::repository()->json($key, $default);
    }

    public static function set(
        string $key,
        mixed $value,
        string $valueType = 'string',
        string $group = 'system',
        bool $isPublicSafe = false,
        ?int $updatedBy = null
    ): void {
        static::repository()->set($key, $value, $valueType, $group, $isPublicSafe, $updatedBy);
    }
}
