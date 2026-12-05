<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Security;

use App\Http\Controllers\Controller;
use App\Models\System\SystemAuditLog;
use App\Platform\Audit\UnifiedAuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class CspViolationReportController extends Controller
{
    public const MAX_PAYLOAD_BYTES = 2048;

    public const RECENT_VIOLATIONS_CACHE_KEY = 'security.csp.recent_violations';

    /**
     * Handle incoming Content Security Policy (CSP) violation reports from client browsers.
     * Enforces strict 2 KB payload truncation before logging to prevent log-flooding DoS.
     */
    public function __invoke(Request $request): Response|JsonResponse
    {
        $rawContent = (string) $request->getContent();
        if ($rawContent === '') {
            return response()->noContent();
        }

        $wasTruncated = strlen($rawContent) > self::MAX_PAYLOAD_BYTES;
        $boundedRaw = substr($rawContent, 0, self::MAX_PAYLOAD_BYTES);

        $decoded = json_decode($rawContent, true);
        if (! is_array($decoded)) {
            $decoded = json_decode($boundedRaw, true);
        }

        if (! is_array($decoded)) {
            $this->logRawFallback($boundedRaw, $wasTruncated, $request);

            return response()->noContent();
        }

        // Standard CSP Level 2 format {"csp-report": {...}}
        if (isset($decoded['csp-report']) && is_array($decoded['csp-report'])) {
            $this->logViolation($decoded['csp-report'], $wasTruncated, $request);

            return response()->noContent();
        }

        // Reporting API format [{"type": "csp-violation", "body": {...}}]
        if (array_is_list($decoded)) {
            $logged = 0;
            foreach ($decoded as $entry) {
                if ($logged >= 5) {
                    break;
                }
                if (is_array($entry) && ($entry['type'] ?? '') === 'csp-violation' && isset($entry['body']) && is_array($entry['body'])) {
                    $this->logViolation($entry['body'], $wasTruncated, $request);
                    $logged++;
                }
            }

            return response()->noContent();
        }

        $this->logViolation($decoded, $wasTruncated, $request);

        return response()->noContent();
    }

    /**
     * @param  array<string, mixed>  $report
     */
    protected function logViolation(array $report, bool $wasTruncated, Request $request): void
    {
        $payload = [
            'document_uri' => $this->truncateString($report['document-uri'] ?? $report['documentURI'] ?? null, 256),
            'violated_directive' => $this->truncateString($report['violated-directive'] ?? $report['violatedDirective'] ?? null, 128),
            'effective_directive' => $this->truncateString($report['effective-directive'] ?? $report['effectiveDirective'] ?? null, 128),
            'blocked_uri' => $this->truncateString($report['blocked-uri'] ?? $report['blockedURI'] ?? null, 256),
            'source_file' => $this->truncateString($report['source-file'] ?? $report['sourceFile'] ?? null, 256),
            'line_number' => isset($report['line-number']) || isset($report['lineNumber'])
                ? (int) ($report['line-number'] ?? $report['lineNumber'])
                : null,
            'disposition' => $this->truncateString($report['disposition'] ?? 'enforce', 32),
            'client_ip' => $this->truncateString($request->ip(), 45),
            'user_agent' => $this->truncateString($request->userAgent(), 200),
            'truncated' => $wasTruncated,
        ];

        $payload = $this->enforcePayloadByteLimit($payload);

        Log::channel('single')->warning('CSP Violation detected', $payload);

        $this->cacheRecentViolation($payload);
        $this->persistAuditViolation($payload, $request);
    }

    protected function logRawFallback(string $boundedRaw, bool $wasTruncated, Request $request): void
    {
        $payload = $this->enforcePayloadByteLimit([
            'document_uri' => null,
            'violated_directive' => 'malformed-report',
            'effective_directive' => null,
            'blocked_uri' => null,
            'raw_excerpt' => $this->truncateString($boundedRaw, 1024),
            'client_ip' => $this->truncateString($request->ip(), 45),
            'user_agent' => $this->truncateString($request->userAgent(), 200),
            'truncated' => $wasTruncated,
        ]);

        Log::channel('single')->warning('CSP Violation detected', $payload);
        $this->cacheRecentViolation($payload);
        $this->persistAuditViolation($payload, $request);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function cacheRecentViolation(array $payload): void
    {
        try {
            $recent = Cache::get(self::RECENT_VIOLATIONS_CACHE_KEY, []);
            $recent = is_array($recent) ? $recent : [];
            $entry = array_merge($payload, [
                'reported_at' => now()->toIso8601String(),
            ]);
            array_unshift($recent, $entry);
            Cache::put(self::RECENT_VIOLATIONS_CACHE_KEY, array_slice($recent, 0, 25), now()->addHours(24));
        } catch (\Throwable) {
        }
    }

    /**
     * Ensure total serialized JSON payload does not exceed 2048 bytes.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    protected function enforcePayloadByteLimit(array $payload): array
    {
        $encoded = (string) json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (strlen($encoded) <= self::MAX_PAYLOAD_BYTES) {
            return $payload;
        }

        $payload['truncated'] = true;
        foreach (['raw_excerpt', 'source_file', 'blocked_uri', 'document_uri', 'user_agent'] as $trimKey) {
            if (isset($payload[$trimKey]) && is_string($payload[$trimKey])) {
                $payload[$trimKey] = substr($payload[$trimKey], 0, 96);
            }
            $encoded = (string) json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if (strlen($encoded) <= self::MAX_PAYLOAD_BYTES) {
                return $payload;
            }
        }

        return $payload;
    }

    protected function truncateString(mixed $value, int $maxBytes): ?string
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        if (strlen($value) <= $maxBytes) {
            return $value;
        }

        return substr($value, 0, $maxBytes);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function persistAuditViolation(array $payload, Request $request): void
    {
        try {
            if (class_exists(UnifiedAuditLogger::class)) {
                UnifiedAuditLogger::record(
                    stream: SystemAuditLog::STREAM_SECURITY,
                    action: 'csp.violation',
                    subject: ['type' => 'csp', 'id' => (string) ($payload['violated_directive'] ?? 'unknown'), 'label' => (string) ($payload['blocked_uri'] ?? 'csp')],
                    metadata: $payload,
                    module: 'csp',
                    status: 'blocked',
                    severity: 'warning',
                );

                return;
            }

            if (Schema::hasTable('system_audit_logs')) {
                SystemAuditLog::create([
                    'stream' => SystemAuditLog::STREAM_SECURITY,
                    'module' => 'csp',
                    'action' => 'csp.violation',
                    'status' => 'blocked',
                    'severity' => 'warning',
                    'ip_address' => $request->ip(),
                    'user_agent' => $this->truncateString($request->userAgent(), 200),
                    'metadata' => $payload,
                    'occurred_at' => now(),
                ]);
            }
        } catch (\Throwable) {
        }
    }
}
