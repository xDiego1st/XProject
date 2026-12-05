<?php

declare(strict_types=1);

namespace App\Platform\Settings;

use App\Platform\Security\UrlSafetyValidator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;

class SmartNavigationService
{
    public const SETTINGS_KEY = 'sidebar_navigation_confirmations';

    public const CACHE_KEY = 'smart_navigation_rules_cache';

    public const CACHE_TTL = 3600;

    /**
     * Default cross-layout rules built-in to the application (brand-neutral).
     *
     * @return array<string, array<string, mixed>>
     */
    public static function getDefaultRules(): array
    {
        $configured = config('sidebar.smart_navigation_defaults', []);

        return is_array($configured) ? $configured : [];
    }

    /**
     * Get stored database overrides.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function getStoredOverrides(): array
    {
        try {
            $raw = WebSettings::get(self::SETTINGS_KEY);
            if (! empty($raw)) {
                if (is_array($raw)) {
                    return $raw;
                }
                $decoded = json_decode((string) $raw, true);
                if (is_array($decoded)) {
                    return $decoded;
                }
            }
        } catch (\Throwable) {
            // Silently fallback to empty array
        }

        return [];
    }

    /**
     * Get all effective navigation rules (defaults merged with database overrides).
     *
     * @return array<string, array<string, mixed>>
     */
    public static function getAllRules(): array
    {
        return Cache::remember(self::CACHE_KEY, self::CACHE_TTL, static function (): array {
            $defaults = static::getDefaultRules();
            $overrides = static::getStoredOverrides();

            $merged = $defaults;
            foreach ($overrides as $route => $rule) {
                if (! is_array($rule)) {
                    continue;
                }

                if (isset($merged[$route]) && is_array($merged[$route])) {
                    $merged[$route] = array_merge($merged[$route], $rule);
                } else {
                    $merged[$route] = $rule;
                }
            }

            return $merged;
        });
    }

    /**
     * Get rule for a specific route.
     *
     * @return array<string, mixed>|null
     */
    public static function getRuleForRoute(?string $route): ?array
    {
        if (empty($route)) {
            return null;
        }

        $rules = static::getAllRules();

        return $rules[$route] ?? null;
    }

    /**
     * Check if a route requires navigation confirmation.
     */
    public static function requiresConfirmation(?string $route): bool
    {
        $rule = static::getRuleForRoute($route);

        return ! empty($rule['enabled']);
    }

    /**
     * Save rules to database and clear cache (requires settings.manage / SUPER-ADMIN).
     *
     * @param  array<string, array<string, mixed>>  $rules
     */
    public static function saveRules(array $rules): void
    {
        Gate::authorize('settings.manage');

        $sanitized = [];
        foreach ($rules as $route => $rule) {
            if (! is_string($route) || $route === '' || ! is_array($rule)) {
                continue;
            }

            $layout = (string) ($rule['layout'] ?? 'different');
            if (! in_array($layout, ['map', 'public', 'fullscreen', 'different'], true)) {
                $layout = 'different';
            }

            $sanitized[$route] = [
                'enabled' => (bool) ($rule['enabled'] ?? false),
                'layout' => $layout,
                'layout_name' => trim(strip_tags((string) ($rule['layout_name'] ?? 'Tata Letak Khusus'))),
                'title' => trim(strip_tags((string) ($rule['title'] ?? $route))),
                'desc' => trim(strip_tags((string) ($rule['desc'] ?? ''))),
                'allow_new_tab' => (bool) ($rule['allow_new_tab'] ?? true),
                'allow_same_tab' => (bool) ($rule['allow_same_tab'] ?? true),
            ];
        }

        WebSettings::set(self::SETTINGS_KEY, json_encode($sanitized) ?: '{}', 'string', 'navigation', false);
        static::clearCache();
    }

    /**
     * Reset rules to system defaults (requires settings.manage / SUPER-ADMIN).
     */
    public static function resetToDefaults(): void
    {
        Gate::authorize('settings.manage');

        WebSettings::set(self::SETTINGS_KEY, '{}', 'string', 'navigation', false);
        static::clearCache();
    }

    /**
     * Clear cached navigation rules.
     */
    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Recursively enrich leaf menu items with navigation confirmation metadata.
     *
     * @param  array<int, array<string, mixed>>  $menus
     */
    public static function enrichMenuItems(array &$menus): void
    {
        $rules = static::getAllRules();

        foreach ($menus as &$item) {
            if (isset($item['heading'])) {
                continue;
            }

            $hasChildren = ! empty($item['children']) && is_array($item['children']);

            // Only attach navigation_confirm to leaf clickable targets without children.
            // Accordion parent toggles (.nk-menu-toggle) MUST NEVER trigger confirmation modals.
            if (! $hasChildren) {
                $route = $item['route'] ?? null;
                if ($route && isset($rules[$route])) {
                    $item['navigation_confirm'] = $rules[$route];
                } elseif (! empty($item['navigation_confirm']) && is_array($item['navigation_confirm'])) {
                    $item['navigation_confirm'] = array_merge([
                        'enabled' => true,
                        'layout' => 'different',
                        'layout_name' => 'Tata Letak Khusus',
                        'title' => $item['label'] ?? 'Navigasi Lanjutan',
                        'desc' => $item['desc'] ?? 'Halaman ini menggunakan tata letak tampilan tersendiri.',
                        'allow_new_tab' => true,
                        'allow_same_tab' => true,
                    ], $item['navigation_confirm']);
                }

                if (! empty($item['url']) && is_string($item['url']) && ! static::isSafeDestination($item['url'])) {
                    $item['url'] = '#';
                    unset($item['navigation_confirm']);
                }
            } else {
                unset($item['navigation_confirm']);
                static::enrichMenuItems($item['children']);
            }
        }
    }

    /**
     * Security check: enforce internal safe URL or explicitly trusted HTTPS external domain
     * to prevent Open Redirect, protocol-relative URLs, and javascript:/data: XSS vectors.
     */
    public static function isSafeDestination(string $url): bool
    {
        $url = trim($url);

        if ($url === '' || $url === '#') {
            return false;
        }

        if (UrlSafetyValidator::isInternalSafeUrl($url)) {
            return true;
        }

        $trustedDomains = config('sidebar.trusted_external_domains', []);
        if (! is_array($trustedDomains) || $trustedDomains === []) {
            return false;
        }

        $parts = parse_url($url);
        if (! is_array($parts)) {
            return false;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower(trim((string) ($parts['host'] ?? ''), '[]'));
        if ($scheme !== 'https' || $host === '') {
            return false;
        }

        foreach ($trustedDomains as $domain) {
            if (! is_string($domain) || $domain === '') {
                continue;
            }
            $normalizedDomain = strtolower(trim($domain));
            if ($host === $normalizedDomain || str_ends_with($host, '.'.$normalizedDomain)) {
                return UrlSafetyValidator::isSafeExternalUrl($url);
            }
        }

        return false;
    }
}
