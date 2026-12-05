<?php

declare(strict_types=1);

namespace App\Extensions\AiAssistant\Services;

use App\Platform\Audit\AuditPiiRedactor;

/**
 * Mandatory PII Redaction Gateway (DEC-13 / PROP-AI-01).
 * Strips emails, phone numbers, Indonesian NIK (16 digits), Bearer/API tokens, JWTs,
 * and sensitive key/value pairs BEFORE any prompt or diagnostic excerpt leaves the app boundary.
 */
class AiPiiRedactionGateway
{
    /**
     * @return array{redacted: string, redactions_count: int}
     */
    public function redactText(string $input): array
    {
        $count = 0;
        $output = $input;

        $patterns = [
            // JWTs (header.payload.signature)
            '/\beyJ[A-Za-z0-9_\-]+\.[A-Za-z0-9_\-]+\.[A-Za-z0-9_\-]+\b/' => '[REDACTED_JWT]',
            // Bearer tokens & sk_/whsec_/pk_ keys
            '/\b(?:Bearer\s+[A-Za-z0-9\-._~+\/]+=*|(?:sk|pk|whsec|ghp|xoxb)_[A-Za-z0-9_\-]{12,})\b/i' => '[REDACTED_TOKEN]',
            // Emails
            '/[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}/' => '[REDACTED_EMAIL]',
            // Indonesian 16-digit NIK / Credit card style long IDs
            '/\b\d{16}\b/' => '[REDACTED_NIK]',
            // Phone numbers (+62..., 08..., international)
            '/(?:\+62|62|0)8[1-9][0-9\-\s]{7,12}\b/' => '[REDACTED_PHONE]',
            // Explicit password/secret assignments in logs
            '/(?:password|passwd|secret|api_key|token)\s*[:=]\s*["\']?[^\s,"\']+["\']?/i' => '[REDACTED_SECRET]',
        ];

        foreach ($patterns as $regex => $replacement) {
            $replaced = preg_replace($regex, $replacement, $output, -1, $hits);
            if ($replaced !== null) {
                $output = $replaced;
                $count += (int) $hits;
            }
        }

        return [
            'redacted' => $output,
            'redactions_count' => $count,
        ];
    }

    /**
     * Redact structured array payloads via AuditPiiRedactor plus deep text scrubbing.
     *
     * @param  array<string, mixed>  $data
     * @return array{redacted: array<string, mixed>, redactions_count: int}
     */
    public function redactArray(array $data): array
    {
        $baseRedacted = AuditPiiRedactor::redact($data);
        $totalCount = 0;

        $walk = function (mixed $value) use (&$walk, &$totalCount): mixed {
            if (is_array($value)) {
                $out = [];
                foreach ($value as $k => $v) {
                    $out[$k] = $walk($v);
                }

                return $out;
            }

            if (is_string($value)) {
                $res = $this->redactText($value);
                $totalCount += $res['redactions_count'];

                return $res['redacted'];
            }

            return $value;
        };

        /** @var array<string, mixed> $cleaned */
        $cleaned = $walk($baseRedacted);

        return [
            'redacted' => $cleaned,
            'redactions_count' => $totalCount,
        ];
    }
}
