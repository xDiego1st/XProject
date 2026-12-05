<?php

declare(strict_types=1);

namespace App\Platform\Settings;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Schema;

class UserPreferenceService
{
    public const LOCALE_COOKIE = 'app_locale';

    private static ?bool $hasPreferencesColumn = null;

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

        if ($this->hasPreferencesColumn()) {
            $user->forceFill(['preferences' => $merged])->save();
        }

        if (app()->bound('session')) {
            session()->put('app_locale', $merged['locale']);
        }

        $this->queueLocaleCookie($merged['locale']);

        return $merged;
    }

    public function setLocale(?User $user, string $locale): string
    {
        $normalized = $this->normalizeLocale($locale);

        if (app()->bound('session')) {
            session()->put('app_locale', $normalized);
        }

        $this->queueLocaleCookie($normalized);

        if ($user instanceof User) {
            $this->update($user, ['locale' => $normalized]);
        }

        return $normalized;
    }

    public function resolveRequestLocale(Request $request): string
    {
        $user = $request->user();
        if ($user instanceof User) {
            $stored = is_array($user->preferences ?? null) ? $user->preferences : [];
            $userLocale = trim((string) ($stored['locale'] ?? ''));
            if ($userLocale !== '') {
                return $this->normalizeLocale($userLocale);
            }
        }

        if ($request->hasSession()) {
            $sessionLocale = trim((string) $request->session()->get('app_locale', ''));
            if ($sessionLocale !== '') {
                return $this->normalizeLocale($sessionLocale);
            }
        }

        $cookieLocale = trim((string) $request->cookie(self::LOCALE_COOKIE, ''));
        if ($cookieLocale !== '') {
            return $this->normalizeLocale($cookieLocale);
        }

        if ($request->is('api/*')) {
            $headerLocale = trim((string) $request->header('X-Locale', ''));
            if ($headerLocale !== '') {
                return $this->normalizeLocale($headerLocale);
            }

            $acceptHeader = trim((string) $request->header('Accept-Language', ''));
            if ($acceptHeader !== '' && strtolower($acceptHeader) !== 'en-us,en;q=0.5') {
                $preferred = $request->getPreferredLanguage(array_keys(self::ALLOWED_LOCALES));
                if (is_string($preferred) && $preferred !== '') {
                    return $this->normalizeLocale($preferred);
                }
            }
        }

        return $this->defaults()['locale'];
    }

    /**
     * @return array<string, string>
     */
    public function localizedLocales(): array
    {
        return self::ALLOWED_LOCALES;
    }

    /**
     * @return array<string, string>
     */
    public function localizedTableDensities(): array
    {
        return [
            'comfortable' => __('profile.preferences.density_comfortable'),
            'compact' => __('profile.preferences.density_compact'),
        ];
    }

    public function normalizeLocale(string $locale): string
    {
        $clean = strtolower(trim($locale));
        if (str_contains($clean, '-')) {
            $clean = explode('-', $clean)[0];
        } elseif (str_contains($clean, '_')) {
            $clean = explode('_', $clean)[0];
        }

        return array_key_exists($clean, self::ALLOWED_LOCALES) ? $clean : 'id';
    }

    protected function hasPreferencesColumn(): bool
    {
        if (self::$hasPreferencesColumn === null) {
            self::$hasPreferencesColumn = Schema::hasTable('users') && Schema::hasColumn('users', 'preferences');
        }

        return self::$hasPreferencesColumn;
    }

    protected function queueLocaleCookie(string $locale): void
    {
        Cookie::queue(cookie(
            self::LOCALE_COOKIE,
            $locale,
            60 * 24 * 365,
            '/',
            null,
            null,
            true,
            false,
            'lax'
        ));
    }
}
