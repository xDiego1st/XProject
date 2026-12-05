<?php

declare(strict_types=1);

return [
    'driver' => env('AI_ASSISTANT_DRIVER', 'local'), // local | http
    'daily_token_budget' => (int) env('AI_ASSISTANT_DAILY_TOKEN_BUDGET', 100000),
    'endpoint_url' => env('AI_ASSISTANT_ENDPOINT_URL'),
    'api_key' => env('AI_ASSISTANT_API_KEY'),
    'model' => env('AI_ASSISTANT_MODEL', 'gpt-4o-mini'),
    'timeout_seconds' => (int) env('AI_ASSISTANT_TIMEOUT', 15),
];
