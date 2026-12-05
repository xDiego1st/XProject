<?php

$parseCorsOrigins = static function (?string $raw): array {
    if (is_string($raw) && trim($raw) !== '') {
        $origins = array_values(array_filter(array_map('trim', explode(',', $raw))));
        if ($origins !== []) {
            return $origins;
        }
    }

    $appUrl = trim((string) env('APP_URL', 'http://localhost'));

    return $appUrl !== '' ? [$appUrl] : ['http://localhost'];
};

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | Configure allowed origins via CORS_ALLOWED_ORIGINS (comma-separated).
    | Defaults safely to APP_URL instead of a wildcard.
    |
    */

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    'allowed_origins' => $parseCorsOrigins(env('CORS_ALLOWED_ORIGINS')),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => (bool) env('CORS_SUPPORTS_CREDENTIALS', false),

];
