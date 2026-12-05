<?php

declare(strict_types=1);

namespace App\Platform\Logging;

use App\Platform\Audit\CorrelationContextMiddleware;
use Monolog\Formatter\JsonFormatter;
use Monolog\LogRecord;

class StructuredJsonLogFormatter extends JsonFormatter
{
    /** @var array<int, string> */
    private const REDACTED_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'token',
        'access_token',
        'refresh_token',
        'secret',
        'client_secret',
        'api_key',
        'authorization',
        'cookie',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    public function format(LogRecord $record): string
    {
        $request = app()->bound('request') ? app('request') : null;
        $correlationId = $request !== null ? CorrelationContextMiddleware::currentId($request) : null;
        $actorId = null;

        try {
            if (auth()->hasUser()) {
                $actorId = auth()->id();
            }
        } catch (\Throwable) {
            $actorId = null;
        }

        $payload = [
            'timestamp' => $record->datetime->format('Y-m-d\TH:i:s.uP'),
            'level' => $record->level->getName(),
            'channel' => $record->channel,
            'message' => $record->message,
            'app' => (string) config('app.name', 'ProjectStarter'),
            'env' => (string) config('app.env', 'production'),
            'correlation_id' => $correlationId,
            'actor_id' => $actorId,
            'context' => $this->redactRecursive($record->context),
            'extra' => $this->redactRecursive($record->extra),
        ];

        return $this->toJson($payload, true)."\n";
    }

    /**
     * @param  array<mixed>  $data
     * @return array<mixed>
     */
    private function redactRecursive(array $data): array
    {
        $sanitized = [];

        foreach ($data as $key => $value) {
            $lowerKey = strtolower((string) $key);
            if (in_array($lowerKey, self::REDACTED_KEYS, true) || str_contains($lowerKey, 'secret') || str_contains($lowerKey, 'password')) {
                $sanitized[$key] = '[REDACTED]';

                continue;
            }

            if (is_array($value)) {
                $sanitized[$key] = $this->redactRecursive($value);
            } else {
                $sanitized[$key] = $value;
            }
        }

        return $sanitized;
    }
}
