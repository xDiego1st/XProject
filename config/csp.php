<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Content Security Policy (CSP) Master Toggle
    |--------------------------------------------------------------------------
    */
    'enabled' => (bool) env('CSP_ENABLED', false),

    /*
    |--------------------------------------------------------------------------
    | Report-Only Mode
    |--------------------------------------------------------------------------
    */
    'report_only' => (bool) env('CSP_REPORT_ONLY', false),

    /*
    |--------------------------------------------------------------------------
    | Violation Report Endpoint
    |--------------------------------------------------------------------------
    */
    'report_uri' => env('CSP_REPORT_URI', '/api/csp-violations'),

    /*
    |--------------------------------------------------------------------------
    | Allow Unsafe Eval
    |--------------------------------------------------------------------------
    */
    'allow_eval' => (bool) env('CSP_ALLOW_EVAL', false),

    /*
    |--------------------------------------------------------------------------
    | CSP Directives (Strict Nonce Script Execution, Zero 'unsafe-inline' Scripts)
    |--------------------------------------------------------------------------
    */
    'directives' => [
        'default-src' => [
            "'self'",
        ],
        'script-src' => [
            "'self'",
            "'strict-dynamic'",
            'blob:',
            'data:',
            'https:',
        ],
        'style-src' => [
            "'self'",
            "'unsafe-inline'",
            'https:',
            'https://fonts.googleapis.com',
        ],
        'img-src' => [
            "'self'",
            'data:',
            'blob:',
            'https:',
        ],
        'font-src' => [
            "'self'",
            'data:',
            'https:',
            'https://fonts.gstatic.com',
        ],
        'connect-src' => [
            "'self'",
            'https:',
            'wss:',
        ],
        'worker-src' => [
            "'self'",
            'blob:',
        ],
        'frame-src' => [
            "'self'",
        ],
        'child-src' => [
            "'self'",
            'blob:',
        ],
        'frame-ancestors' => [
            "'self'",
        ],
        'base-uri' => [
            "'self'",
        ],
        'form-action' => [
            "'self'",
        ],
    ],
];
