<?php

declare(strict_types=1);

namespace App\Platform\Audit;

final class AuditPiiRedactor
{
    public const REDACTED = '[REDACTED]';

    /**
     * @var array<int, string>
     */
    private const SENSITIVE_KEY_PATTERNS = [
        '/^password/i',
        '/_password$/i',
        '/^current_password$/i',
        '/^new_password$/i',
        '/password_hash/i',
        '/token/i',
        '/secret/i',
        '/^otp/i',
        '/_otp$/i',
        '/^two_factor_/i',
        '/^recovery_codes$/i',
        '/^api_key/i',
        '/^credentials/i',
        '/^authorization$/i',
        '/^private_key/i',
        '/^passphrase/i',
        '/^client_secret/i',
        '/^x-api-key$/i',
    ];

    /**
     * Recursively redact sensitive keys, encrypted field ciphertexts (enc:v1:*),
     * and model-specific $auditRedact / $hidden fields.
     *
     * @param  array<string, mixed>|null  $payload
     * @param  array<int, string>  $extraRedactKeys
     * @return array<string, mixed>|null
     */
    public static function redact(?array $payload, array $extraRedactKeys = []): ?array
    {
        if ($payload === null) {
            return null;
        }

        $normalizedExtra = array_values(array_unique(array_filter(array_map(
            static fn (mixed $k): string => strtolower(trim((string) $k)),
            $extraRedactKeys
        ), static fn (string $k): bool => $k !== '')));

        /** @var array<string, mixed> $redacted */
        $redacted = self::redactArray($payload, $normalizedExtra);

        return $redacted;
    }

    /**
     * @param  array<mixed>  $data
     * @param  array<int, string>  $extraRedactKeys
     * @return array<mixed>
     */
    private static function redactArray(array $data, array $extraRedactKeys): array
    {
        $result = [];

        foreach ($data as $key => $value) {
            $keyStr = is_string($key) ? $key : (string) $key;

            if (is_string($key) && self::isSensitiveKey($keyStr, $extraRedactKeys)) {
                $result[$key] = self::REDACTED;

                continue;
            }

            $result[$key] = self::redactValue($value, $extraRedactKeys);
        }

        return $result;
    }

    /**
     * @param  array<int, string>  $extraRedactKeys
     */
    private static function redactValue(mixed $value, array $extraRedactKeys): mixed
    {
        if (is_array($value)) {
            return self::redactArray($value, $extraRedactKeys);
        }

        if (is_object($value)) {
            if ($value instanceof \JsonSerializable) {
                $serialized = $value->jsonSerialize();

                return is_array($serialized)
                    ? self::redactArray($serialized, $extraRedactKeys)
                    : self::redactValue($serialized, $extraRedactKeys);
            }

            if (method_exists($value, 'toArray')) {
                $arr = $value->toArray();

                return is_array($arr)
                    ? self::redactArray($arr, $extraRedactKeys)
                    : $arr;
            }

            if ($value instanceof \DateTimeInterface) {
                return $value->format(\DateTimeInterface::ATOM);
            }

            return self::redactArray(get_object_vars($value), $extraRedactKeys);
        }

        if (is_string($value)) {
            if (self::isEncryptedPayload($value)) {
                return self::REDACTED;
            }

            $trimmed = trim($value);
            if (($trimmed !== '') && ($trimmed[0] === '{' || $trimmed[0] === '[')) {
                $decoded = json_decode($trimmed, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    return json_encode(
                        self::redactArray($decoded, $extraRedactKeys),
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                    );
                }
            }
        }

        return $value;
    }

    /**
     * @param  array<int, string>  $extraRedactKeys
     */
    private static function isSensitiveKey(string $key, array $extraRedactKeys): bool
    {
        $lower = strtolower(trim($key));

        if ($lower === '') {
            return false;
        }

        if (in_array($lower, $extraRedactKeys, true)) {
            return true;
        }

        foreach (self::SENSITIVE_KEY_PATTERNS as $pattern) {
            if (preg_match($pattern, $lower) === 1) {
                return true;
            }
        }

        return false;
    }

    private static function isEncryptedPayload(string $value): bool
    {
        return str_starts_with(trim($value), 'enc:v1:');
    }
}
