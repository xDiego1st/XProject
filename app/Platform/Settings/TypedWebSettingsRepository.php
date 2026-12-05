<?php

declare(strict_types=1);

namespace App\Platform\Settings;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TypedWebSettingsRepository
{
    public const CACHE_KEY = 'websettings:all_map:v2';

    public const LEGACY_CACHE_KEY = 'websettings:all_map:v1';

    public const CACHE_TTL = 600;

    /**
     * Per-request static memoization of all settings rows.
     *
     * @var array<string, array{key: string, group: string, raw_value: ?string, value_type: string, is_public_safe: bool}>|null
     */
    protected static ?array $memoizedRecords = null;

    protected static ?bool $hasLegacyColumnsCache = null;

    /**
     * Retrieve all settings as key => typed value map using bulk cache + static memoization.
     *
     * @return array<string, mixed>
     */
    public function all(): array
    {
        $records = $this->records();
        $result = [];

        foreach ($records as $key => $record) {
            $result[$key] = $this->castValue($record['raw_value'], $record['value_type']);
        }

        return $result;
    }

    /**
     * Retrieve full metadata records keyed by setting key.
     *
     * @return array<string, array{key: string, group: string, raw_value: ?string, value_type: string, is_public_safe: bool}>
     */
    public function records(): array
    {
        if (static::$memoizedRecords !== null) {
            return static::$memoizedRecords;
        }

        static::$memoizedRecords = Cache::remember(
            self::CACHE_KEY,
            self::CACHE_TTL,
            fn (): array => $this->loadAllFromDatabase()
        );

        return static::$memoizedRecords;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $records = $this->records();

        if (! array_key_exists($key, $records)) {
            return $default;
        }

        $record = $records[$key];
        if ($record['raw_value'] === null) {
            return $default;
        }

        return $this->castValue($record['raw_value'], $record['value_type'], $default);
    }

    public function bool(string $key, bool $default = false): bool
    {
        $records = $this->records();
        if (! array_key_exists($key, $records)) {
            return $default;
        }

        $raw = $records[$key]['raw_value'];
        if ($raw === null || $raw === '') {
            return $default;
        }

        return $this->toBoolean($raw);
    }

    public function int(string $key, int $default = 0): int
    {
        $records = $this->records();
        if (! array_key_exists($key, $records)) {
            return $default;
        }

        $raw = $records[$key]['raw_value'];
        if ($raw === null || $raw === '' || ! is_numeric($raw)) {
            return $default;
        }

        return (int) $raw;
    }

    /**
     * @param  array<mixed>  $default
     * @return array<mixed>
     */
    public function json(string $key, array $default = []): array
    {
        $value = $this->get($key, $default);
        if (is_array($value)) {
            return $value;
        }

        if (is_string($value) && $value !== '') {
            $decoded = json_decode($value, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return $default;
    }

    /**
     * Return only settings explicitly marked as public-safe.
     *
     * @return array<string, mixed>
     */
    public function publicSafe(): array
    {
        $result = [];

        foreach ($this->records() as $key => $record) {
            if ($record['is_public_safe'] && $record['value_type'] !== 'encrypted') {
                $result[$key] = $this->castValue($record['raw_value'], $record['value_type']);
            }
        }

        return $result;
    }

    public function set(
        string $key,
        mixed $value,
        string $valueType = 'string',
        string $group = 'system',
        bool $isPublicSafe = false,
        ?int $updatedBy = null
    ): void {
        $normalizedType = $this->normalizeValueType($valueType);
        $serialized = $this->serializeValue($value, $normalizedType);

        $payload = [
            'group' => $group,
            'value' => $serialized,
            'value_type' => $normalizedType,
            'is_public_safe' => $normalizedType === 'encrypted' ? false : $isPublicSafe,
            'updated_by' => $updatedBy ?? (auth()->check() ? (int) auth()->id() : null),
            'updated_at' => now(),
        ];

        if ($this->hasLegacyColumns()) {
            $payload['name'] = $key;
            $payload['data'] = $serialized;
            $payload['type'] = in_array($valueType, ['link', 'feature', 'value'], true) ? $valueType : 'value';
        }

        $existing = DB::table('web_settings')->where('key', $key)->first();
        if (! $existing && $this->hasLegacyColumns()) {
            $existing = DB::table('web_settings')->where('name', $key)->first();
        }

        if ($existing) {
            DB::table('web_settings')
                ->where('id', $existing->id)
                ->update(array_merge($payload, ['key' => $key]));
        } else {
            DB::table('web_settings')->insert(array_merge($payload, [
                'key' => $key,
                'created_at' => now(),
            ]));
        }

        $this->forgetCache($key);
    }

    public function forgetCache(?string $key = null): void
    {
        static::$memoizedRecords = null;
        static::$hasLegacyColumnsCache = null;

        Cache::forget(self::CACHE_KEY);
        Cache::forget(self::LEGACY_CACHE_KEY);

        if ($key !== null && $key !== '') {
            Cache::forget("websetting:{$key}");
        }

        if ($key === SmartNavigationService::SETTINGS_KEY || $key === null) {
            Cache::forget(SmartNavigationService::CACHE_KEY);
        }
    }

    /**
     * Collect all non-empty branding/media asset paths managed in web_settings.
     *
     * @return array<int, string>
     */
    public function collectManagedAssetPaths(): array
    {
        $assetKeys = [
            'app_logo',
            'app_logo_light',
            'app_logo_dark',
            'app_icon',
            'public_logo',
            'login_banner_image',
            'preloader_bg',
        ];

        $paths = [];
        foreach ($assetKeys as $assetKey) {
            $raw = $this->get($assetKey);
            if (! is_string($raw)) {
                continue;
            }

            $normalized = ltrim(trim(str_replace('\\', '/', $raw)), '/');
            if ($normalized !== '') {
                $paths[] = $normalized;
            }
        }

        return array_values(array_unique($paths));
    }

    public function hasLegacyColumns(): bool
    {
        if (static::$hasLegacyColumnsCache === null) {
            try {
                static::$hasLegacyColumnsCache = Schema::hasTable('web_settings')
                    && Schema::hasColumn('web_settings', 'name');
            } catch (\Throwable) {
                static::$hasLegacyColumnsCache = false;
            }
        }

        return static::$hasLegacyColumnsCache;
    }

    /**
     * @return array<string, array{key: string, group: string, raw_value: ?string, value_type: string, is_public_safe: bool}>
     */
    protected function loadAllFromDatabase(): array
    {
        try {
            if (! Schema::hasTable('web_settings')) {
                return [];
            }

            $hasLegacy = $this->hasLegacyColumns();
            $columns = ['key', 'group', 'value', 'value_type', 'is_public_safe'];
            if ($hasLegacy) {
                $columns = array_merge($columns, ['name', 'type', 'data']);
            }

            $rows = DB::table('web_settings')->get($columns);
            $map = [];

            foreach ($rows as $row) {
                $settingKey = (string) ($row->key ?? ($hasLegacy ? ($row->name ?? '') : ''));
                if ($settingKey === '') {
                    continue;
                }

                $rawValue = $row->value ?? ($hasLegacy ? ($row->data ?? null) : null);
                $rawType = (string) ($row->value_type ?? ($hasLegacy ? ($row->type ?? 'string') : 'string'));

                $map[$settingKey] = [
                    'key' => $settingKey,
                    'group' => (string) ($row->group ?? 'system'),
                    'raw_value' => $rawValue === null ? null : (string) $rawValue,
                    'value_type' => $this->normalizeValueType($rawType),
                    'is_public_safe' => (bool) ($row->is_public_safe ?? false),
                ];
            }

            return $map;
        } catch (\Throwable) {
            return [];
        }
    }

    protected function normalizeValueType(?string $valueType): string
    {
        return match (strtolower((string) $valueType)) {
            'boolean', 'bool', 'feature' => 'boolean',
            'integer', 'int' => 'integer',
            'json', 'array' => 'json',
            'encrypted', 'secret' => 'encrypted',
            default => 'string',
        };
    }

    protected function serializeValue(mixed $value, string $valueType): ?string
    {
        if ($value === null) {
            return null;
        }

        return match ($valueType) {
            'boolean' => $this->toBoolean($value) ? '1' : '0',
            'integer' => (string) (int) $value,
            'json' => is_string($value) ? $value : (json_encode($value) ?: '[]'),
            'encrypted' => $value === '' ? '' : Crypt::encryptString((string) $value),
            default => (string) $value,
        };
    }

    protected function castValue(?string $rawValue, string $valueType, mixed $default = null): mixed
    {
        if ($rawValue === null) {
            return $default;
        }

        return match ($valueType) {
            'boolean' => $this->toBoolean($rawValue),
            'integer' => is_numeric($rawValue) ? (int) $rawValue : ($default ?? 0),
            'json' => $this->decodeJson($rawValue, $default),
            'encrypted' => $this->decryptSafe($rawValue, $default),
            default => $rawValue,
        };
    }

    protected function toBoolean(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        return in_array(strtolower(trim((string) $value)), ['1', 'true', 'on', 'yes'], true);
    }

    protected function decodeJson(string $rawValue, mixed $default): mixed
    {
        if ($rawValue === '') {
            return $default;
        }

        $decoded = json_decode($rawValue, true);

        return json_last_error() === JSON_ERROR_NONE ? $decoded : $default;
    }

    protected function decryptSafe(string $rawValue, mixed $default): mixed
    {
        if ($rawValue === '') {
            return '';
        }

        try {
            return Crypt::decryptString($rawValue);
        } catch (\Throwable) {
            return $default;
        }
    }
}
