<?php

declare(strict_types=1);

namespace App\Platform\System\Database;

/**
 * Masks sensitive PII, credentials, and literal string values in SQL fingerprints and EXPLAIN plans.
 */
class DatabasePiiSanitizer
{
    /**
     * Sanitize SQL text by masking credentials, tokens, emails, phones, national IDs, and quoted string literals.
     */
    public function sanitizeSql(string $sql, int $maxLength = 4000, bool $maskAllLiterals = true): string
    {
        $sanitized = trim($sql);
        if ($sanitized === '') {
            return '';
        }

        // Mask password / token / secret literal assignments
        $sanitized = preg_replace(
            '/\b(password|passphrase|secret|token|api_key|two_factor_secret|recovery_codes|pin|otp)\b\s*=\s*\'(?:[^\']|\'\')*\'/iu',
            '$1 = \'[REDACTED]\'',
            $sanitized
        ) ?? $sanitized;

        // Mask Bearer / JWT tokens
        $sanitized = preg_replace(
            '/Bearer\s+[A-Za-z0-9\-_\.]+/i',
            'Bearer [REDACTED_TOKEN]',
            $sanitized
        ) ?? $sanitized;

        // Mask Email literals
        $sanitized = preg_replace(
            '/[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}/',
            '[REDACTED_EMAIL]',
            $sanitized
        ) ?? $sanitized;

        // Mask 16-digit ID numbers
        $sanitized = preg_replace(
            '/(?<!\d)\d{16}(?!\d)/',
            '[REDACTED_ID]',
            $sanitized
        ) ?? $sanitized;

        // Mask E.164 / local phone numbers (8..15 digits with + or leading 0)
        $sanitized = preg_replace(
            '/(?<![a-zA-Z0-9_])(?:\+[1-9]\d{7,14}|0\d{8,13})(?![a-zA-Z0-9_])/',
            '[REDACTED_PHONE]',
            $sanitized
        ) ?? $sanitized;

        // Mask remaining single-quoted string literals (including PostgreSQL E'...' literals), preserving [REDACTED*] markers
        if ($maskAllLiterals) {
            $sanitized = preg_replace("/E'(?!\[REDACTED)(?:\\\\.|''|[^'])*'/i", "'[REDACTED]'", $sanitized) ?? $sanitized;
            $sanitized = preg_replace("/'(?!\[REDACTED)(?:''|[^'])*'/", "'[REDACTED]'", $sanitized) ?? $sanitized;
        }

        if (mb_strlen($sanitized) > $maxLength) {
            return mb_substr($sanitized, 0, $maxLength).' ... [TRUNCATED]';
        }

        return $sanitized;
    }

    /**
     * Sanitize EXPLAIN output lines or structured JSON plan recursively.
     *
     * @param  array<int|string, mixed>|string  $output
     * @return array<int|string, mixed>|string
     */
    public function sanitizeExplainOutput(array|string $output): array|string
    {
        if (is_string($output)) {
            return $this->sanitizeSql($output, 8000, true);
        }

        $clean = [];
        foreach ($output as $key => $value) {
            if (is_array($value)) {
                $clean[$key] = $this->sanitizeExplainOutput($value);
            } elseif (is_string($value)) {
                $clean[$key] = $this->sanitizeSql($value, 8000, true);
            } else {
                $clean[$key] = $value;
            }
        }

        return $clean;
    }

    /**
     * Normalize SQL into a stable template for grouping slow queries by SHA-256 hash.
     */
    public function normalizeSql(string $sql): string
    {
        $normalized = $this->sanitizeSql($sql, 8000, false);

        // Replace single-quoted strings with ?
        $normalized = preg_replace("/E'(?:\\\\.|''|[^'])*'/i", '?', $normalized) ?? $normalized;
        $normalized = preg_replace("/'(?:''|[^'])*'/", '?', $normalized) ?? $normalized;

        // Replace standalone numbers (skip identifiers like col_1)
        $normalized = preg_replace('/(?<![a-zA-Z_])\d+(?:\.\d+)?(?![a-zA-Z_])/', '?', $normalized) ?? $normalized;

        // Collapse large IN (?, ?, ?) lists
        $normalized = preg_replace('/\bIN\s*\(\s*\?(?:\s*,\s*\?)+\s*\)/i', 'IN (?)', $normalized) ?? $normalized;

        // Collapse whitespace
        return preg_replace('/\s+/', ' ', trim($normalized)) ?? trim($normalized);
    }

    public function hashSql(string $normalizedSql): string
    {
        return hash('sha256', $normalizedSql);
    }
}
