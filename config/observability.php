<?php

declare(strict_types=1);

return [
    'metrics' => [
        'enabled' => (bool) env('OBSERVABILITY_METRICS_ENABLED', true),
        'token' => env('OBSERVABILITY_METRICS_TOKEN'),
        'allowed_ips' => array_values(array_filter(array_map(
            static fn (string $ip): string => trim($ip),
            explode(',', (string) env('OBSERVABILITY_METRICS_ALLOWED_IPS', '127.0.0.1,::1'))
        ))),
    ],

    'alert_webhook' => [
        'url' => env('OBSERVABILITY_ALERT_WEBHOOK_URL'),
        'secret' => env('OBSERVABILITY_ALERT_WEBHOOK_SECRET'),
        'timeout_seconds' => (int) env('OBSERVABILITY_ALERT_WEBHOOK_TIMEOUT', 5),
    ],
];
