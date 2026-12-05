<?php

declare(strict_types=1);

$parseIpList = static function (?string $raw, array $defaults = []): array {
    if ($raw === null || trim($raw) === '') {
        return $defaults;
    }

    $items = preg_split('/[\r\n,]+/', $raw) ?: [];
    $parsed = array_values(array_unique(array_filter(array_map(
        static fn (string $ip): string => trim($ip),
        $items
    ), static fn (string $ip): bool => $ip !== '')));

    return $parsed !== [] ? $parsed : $defaults;
};

return [
    /*
    |--------------------------------------------------------------------------
    | Web Application Firewall & Brute-Force Protection
    |--------------------------------------------------------------------------
    */
    'enabled' => (bool) env('SECURITY_ENABLED', true),

    'trusted_proxies' => env('TRUSTED_PROXIES'),

    'temporary_block_minutes' => (int) env('SECURITY_TEMPORARY_BLOCK_MINUTES', 10),

    'max_strikes' => (int) env('SECURITY_MAX_STRIKES', 3),

    'rate_limit_hits' => (int) env('SECURITY_RATE_LIMIT_HITS', 10),

    'rate_limit_window' => (int) env('SECURITY_RATE_LIMIT_WINDOW', 60),

    'api_rate_limit_hits' => (int) env('SECURITY_API_RATE_LIMIT_HITS', 30),

    'api_rate_limit_window' => (int) env('SECURITY_API_RATE_LIMIT_WINDOW', 60),

    'exempt_authenticated' => (bool) env('SECURITY_EXEMPT_AUTHENTICATED', true),

    'whitelist' => $parseIpList(env('SECURITY_WHITELIST_IPS'), ['127.0.0.1', '::1']),

    'emergency_allowlist' => $parseIpList(env('SECURITY_EMERGENCY_ALLOWLIST'), ['127.0.0.1', '::1']),

    'excluded_paths' => [
        'livewire/*',
        'blocked',
        'build/*',
        'assets/*',
        'css/*',
        'js/*',
        'fonts/*',
        'up',
        'up/ready',
    ],

    /*
    |--------------------------------------------------------------------------
    | Password Policy Defaults (Overridden dynamically via IamSetting)
    |--------------------------------------------------------------------------
    */
    'password' => [
        'min_length' => (int) env('SECURITY_MIN_PASSWORD_LENGTH', 8),
        'require_uppercase' => (bool) env('SECURITY_REQUIRE_UPPERCASE', false),
        'require_numeric' => (bool) env('SECURITY_REQUIRE_NUMERIC', false),
        'require_special_char' => (bool) env('SECURITY_REQUIRE_SPECIAL_CHAR', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Domain-Agnostic Field Encryption (AES-256-GCM + HMAC-SHA-256 Blind Index)
    |--------------------------------------------------------------------------
    */
    'field_encryption' => [
        'app_slug' => env('FIELD_ENCRYPTION_APP_SLUG', 'xproject'),
        'active_version' => env('FIELD_ENCRYPTION_ACTIVE_VERSION', 'v1'),
        'blind_index_active_version' => env('FIELD_BLIND_INDEX_ACTIVE_VERSION', 'v1'),
        'keyring_path' => env('FIELD_ENCRYPTION_KEYRING_PATH'),
        'allow_hkdf_fallback' => (bool) env('FIELD_ENCRYPTION_ALLOW_HKDF_FALLBACK', true),
        'master_key' => env('FIELD_ENCRYPTION_MASTER_KEY'),
        'crypto_keys' => env('PLATFORM_CRYPTO_KEYS'),
        'domains' => [
            'default' => [
                'active_version' => env('FIELD_ENCRYPTION_ACTIVE_VERSION', 'v1'),
                'keys' => array_filter([
                    'v1' => env('FIELD_ENCRYPTION_KEY_V1'),
                    'v2' => env('FIELD_ENCRYPTION_KEY_V2'),
                ]),
                'blind_index_active_version' => env('FIELD_BLIND_INDEX_ACTIVE_VERSION', 'v1'),
                'blind_index_keys' => array_filter([
                    'v1' => env('FIELD_BLIND_INDEX_KEY_V1'),
                    'v2' => env('FIELD_BLIND_INDEX_KEY_V2'),
                ]),
            ],
        ],
    ],
];
