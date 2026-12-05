<?php

declare(strict_types=1);

namespace App\Platform\Settings;

use App\Models\User;
use Illuminate\Support\Facades\Schema;

class UserPreferenceService
{
    /** @var array<string, string> */
    public const ALLOWED_LOCALES = [
        'id' => 'Bahasa Indonesia (ID)',
        'en' => 'English (EN)',
    ];

    /** @var array<string, string> */
    public const ALLOWED_TIMEZONES = [
        'Asia/Jakarta' => 'WIB (Asia/Jakarta, UTC+7)',
        'Asia/Makassar' => 'WITA (Asia/Makassar, UTC+8)',
        'Asia/Jayapura' => 'WIT (Asia/Jayapura, UTC+9)',
        'Asia/Singapore' => 'SGT (Asia/Singapore, UTC+8)',
        'UTC' => 'UTC (Coordinated Universal Time)',
    ];

    /** @var array<string, string> */
    public const ALLOWED_DATE_FORMATS = [
        'd M Y' => '05 Des 2026 (d M Y)',
        'd/m/Y' => '05/12/2026 (d/m/Y)',
        'Y-m-d' => '2026-12-05 (ISO Y-m-d)',
        'm/d/Y' => '12/05/2026 (US m/d/Y)',
    ];

    /** @var array<string, string> */
    public const ALLOWED_TABLE_DENSITIES = [
        'comfortable' => 'Nyaman (Standard)',
        'compact' => 'Ringkas (Compact)',
    ];

    /**
     * @return array{locale: string, timezone: string, date_format: string, table_density: string}
     */
    public function defaults(): array
    {
        return [
            'locale' => array_key_exists((string) config('app.locale', 'id'), self::ALLOWED_LOCALES)
                ? (string) config('app.locale', 'id')
                : 'id',
            'timezone' => array_key_exists((string) config('app.timezone', 'Asia/Jakarta'), self::ALLOWED_TIMEZONES)
                ? (string) config('app.timezone', 'Asia/Jakarta')
                : 'Asia/Jakarta',
            'date_format' => 'd M Y',
            'table_density' => 'comfortable',
        ];
    }

    /**
     * @return array{locale: string, timezone: string, date_format: string, table_density: string}
     */
    public function get(?User $user): array
    {
        $defaults = $this->defaults();
        if (! $user instanceof User) {
            return $defaults;
        }

        $stored = is_array($user->preferences ?? null) ? $user->preferences : [];

        return [
            'locale' => $this->normalizeLocale((string) ($stored['locale'] ?? $defaults['locale'])),
            'timezone' => array_key_exists((string) ($stored['timezone'] ?? ''), self::ALLOWED_TIMEZONES)
                ? (string) $stored['timezone']
                : $defaults['timezone'],
            'date_format' => array_key_exists((string) ($stored['date_format'] ?? ''), self::ALLOWED_DATE_FORMATS)
                ? (string) $stored['date_format']
                : $defaults['date_format'],
            'table_density' => array_key_exists((string) ($stored['table_density'] ?? ''), self::ALLOWED_TABLE_DENSITIES)
                ? (string) $stored['table_density']
                : $defaults['table_density'],
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{locale: string, timezone: string, date_format: string, table_density: string}
     */
    public function update(User $user, array $input): array
    {
        $current = $this->get($user);

        $merged = [
            'locale' => array_key_exists('locale', $input)
                ? $this->normalizeLocale((string) $input['locale'])
                : $current['locale'],
            'timezone' => array_key_exists('timezone', $input) && array_key_exists((string) $input['timezone'], self::ALLOWED_TIMEZONES)
                ? (string) $input['timezone']
                : $current['timezone'],
            'date_format' => array_key_exists('date_format', $input) && array_key_exists((string) $input['date_format'], self::ALLOWED_DATE_FORMATS)
                ? (string) $input['date_format']
                : $current['date_format'],
            'table_density' => array_key_exists('table_density', $input) && array_key_exists((string) $input['table_density'], self::ALLOWED_TABLE_DENSITIES)
                ? (string) $input['table_density']
                : $current['table_density'],
        ];

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'preferences')) {
            $user->forceFill(['preferences' => $merged])->save();
        }

        session()->put('app_locale', $merged['locale']);

        return $merged;
    }

    public function setLocale(?User $user, string $locale): string
    {
        $normalized = $this->normalizeLocale($locale);
        session()->put('app_locale', $normalized);

        if ($user instanceof User) {
            $this->update($user, ['locale' => $normalized]);
        }

        return $normalized;
    }

    public function normalizeLocale(string $locale): string
    {
        $clean = strtolower(trim($locale));

        return array_key_exists($clean, self::ALLOWED_LOCALES) ? $clean : 'id';
    }
}
