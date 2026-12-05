<?php

declare(strict_types=1);

namespace App\Extensions\Webhooks\Services;

use App\Extensions\Webhooks\Jobs\DeliverWebhookJob;
use App\Extensions\Webhooks\Models\WebhookDelivery;
use App\Extensions\Webhooks\Models\WebhookEndpoint;
use App\Models\User;
use App\Platform\Audit\SystemAuditLog;
use App\Platform\Audit\UnifiedAuditLogger;
use App\Platform\Iam\FeatureFlagService;
use App\Platform\Security\UrlSafetyValidator;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

class WebhookDispatcherService
{
    /** @var array<string, string> */
    public const AVAILABLE_EVENTS = [
        '*' => 'Semua Event Platform (*)',
        'workflow.transitioned' => 'Workflow Transitioned',
        'workflow.rejected' => 'Workflow Rejected',
        'form.submitted' => 'Dynamic Form Submitted',
        'user.suspended' => 'User Account Suspended',
        'user.activated' => 'User Account Activated',
        'document.generated' => 'Document Generated',
        'webhook.ping' => 'Test Ping Event',
    ];

    public function isEnabled(?User $user = null): bool
    {
        if (! (bool) config('platform.extensions.webhooks.enabled', true)) {
            return false;
        }

        return app(FeatureFlagService::class)->isEnabled('module.webhooks', $user);
    }

    public function generateSecret(): string
    {
        return 'whsec_'.bin2hex(random_bytes(24));
    }

    public function signPayload(string $rawBody, string $secret, int $timestamp): string
    {
        return 'sha256='.hash_hmac('sha256', "{$timestamp}.{$rawBody}", $secret);
    }

    public function verifySignature(
        string $rawBody,
        string $secret,
        int $timestamp,
        string $signatureHeader,
        int $toleranceSeconds = 300
    ): bool {
        if (abs(time() - $timestamp) > max(1, $toleranceSeconds)) {
            return false;
        }

        $expected = $this->signPayload($rawBody, $secret, $timestamp);

        return hash_equals($expected, trim($signatureHeader));
    }

    /**
     * Dispatch an event asynchronously to all active matching endpoints.
     *
     * @param  array<string, mixed>  $data
     */
    public function dispatch(string $event, array $data = []): int
    {
        if (! $this->isEnabled() || ! Schema::hasTable('webhook_endpoints') || ! Schema::hasTable('webhook_deliveries')) {
            return 0;
        }

        $endpoints = WebhookEndpoint::query()
            ->where('is_active', true)
            ->get();

        $count = 0;
        foreach ($endpoints as $endpoint) {
            if (! $endpoint->subscribesTo($event)) {
                continue;
            }

            $delivery = WebhookDelivery::query()->create([
                'webhook_endpoint_id' => $endpoint->id,
                'delivery_uuid' => (string) Str::uuid(),
                'event' => $event,
                'payload' => [
                    'id' => (string) Str::uuid(),
                    'event' => $event,
                    'occurred_at' => now()->toIso8601String(),
                    'app' => (string) config('app.name', 'ProjectStarter'),
                    'data' => $data,
                ],
                'status' => WebhookDelivery::STATUS_PENDING,
                'attempts' => 0,
            ]);

            DeliverWebhookJob::dispatch($delivery->id);
            $count++;
        }

        return $count;
    }

    /**
     * Execute HTTP delivery for a single WebhookDelivery with SSRF validation, HMAC signature & circuit breaker.
     */
    public function deliver(WebhookDelivery $delivery): WebhookDelivery
    {
        $endpoint = $delivery->endpoint;
        if (! $endpoint instanceof WebhookEndpoint || ! $endpoint->is_active) {
            $delivery->update([
                'status' => WebhookDelivery::STATUS_FAILED,
                'error_message' => 'Endpoint tidak aktif atau telah dihapus.',
            ]);

            return $delivery->fresh();
        }

        if (! UrlSafetyValidator::isSafeExternalUrl((string) $endpoint->url)) {
            $this->recordFailure($endpoint, $delivery, null, null, 'URL endpoint ditolak oleh proteksi SSRF (hanya HTTP/HTTPS publik).', 0);

            return $delivery->fresh();
        }

        $timestamp = time();
        $rawBody = json_encode($delivery->payload, JSON_THROW_ON_ERROR);
        $signature = $this->signPayload($rawBody, (string) $endpoint->secret, $timestamp);
        $startedAt = microtime(true);

        try {
            $response = Http::timeout(max(2, min(30, (int) $endpoint->timeout_seconds)))
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'User-Agent' => 'ProjectStarter-Webhooks/1.0',
                    'X-Webhook-Event' => $delivery->event,
                    'X-Webhook-Delivery' => $delivery->delivery_uuid,
                    'X-Webhook-Timestamp' => (string) $timestamp,
                    'X-Webhook-Signature' => $signature,
                ])
                ->withBody($rawBody, 'application/json')
                ->post((string) $endpoint->url);

            $durationMs = (int) round((microtime(true) - $startedAt) * 1000);
            $bodyPreview = Str::limit((string) $response->body(), 2000);

            if ($response->successful()) {
                $delivery->update([
                    'status' => WebhookDelivery::STATUS_DELIVERED,
                    'attempts' => $delivery->attempts + 1,
                    'response_status' => $response->status(),
                    'response_body' => $bodyPreview,
                    'error_message' => null,
                    'duration_ms' => $durationMs,
                    'delivered_at' => now(),
                    'next_retry_at' => null,
                ]);

                $endpoint->update([
                    'consecutive_failures' => 0,
                    'last_delivered_at' => now(),
                ]);

                return $delivery->fresh();
            }

            $this->recordFailure($endpoint, $delivery, $response->status(), $bodyPreview, "HTTP {$response->status()} dari endpoint target.", $durationMs);
        } catch (Throwable $e) {
            $durationMs = (int) round((microtime(true) - $startedAt) * 1000);
            $this->recordFailure($endpoint, $delivery, null, null, Str::limit($e->getMessage(), 500), $durationMs);
        }

        return $delivery->fresh();
    }

    public function replay(WebhookDelivery $original, ?User $actor = null): WebhookDelivery
    {
        $replayed = WebhookDelivery::query()->create([
            'webhook_endpoint_id' => $original->webhook_endpoint_id,
            'delivery_uuid' => (string) Str::uuid(),
            'event' => $original->event,
            'payload' => $original->payload,
            'status' => WebhookDelivery::STATUS_PENDING,
            'attempts' => 0,
        ]);

        UnifiedAuditLogger::record(
            stream: SystemAuditLog::STREAM_SYSTEM,
            action: 'webhook.replayed',
            subject: $replayed->endpoint,
            metadata: [
                'original_delivery_uuid' => $original->delivery_uuid,
                'replayed_delivery_uuid' => $replayed->delivery_uuid,
                'actor_id' => $actor?->id,
            ],
            module: 'webhooks',
        );

        DeliverWebhookJob::dispatch($replayed->id);

        return $replayed;
    }

    public function rotateSecret(WebhookEndpoint $endpoint, ?User $actor = null): string
    {
        $newSecret = $this->generateSecret();
        $endpoint->secret = $newSecret;
        $endpoint->save();

        UnifiedAuditLogger::record(
            stream: SystemAuditLog::STREAM_SECURITY,
            action: 'webhook.secret_rotated',
            subject: $endpoint,
            metadata: ['actor_id' => $actor?->id, 'endpoint_name' => $endpoint->name],
            module: 'webhooks',
            severity: 'warning',
        );

        return $newSecret;
    }

    protected function recordFailure(
        WebhookEndpoint $endpoint,
        WebhookDelivery $delivery,
        ?int $statusCode,
        ?string $responseBody,
        string $errorMessage,
        int $durationMs
    ): void {
        $nextAttempts = $delivery->attempts + 1;
        $maxRetries = max(1, (int) $endpoint->max_retries);
        $exhausted = $nextAttempts >= $maxRetries;

        $delivery->update([
            'status' => $exhausted ? WebhookDelivery::STATUS_FAILED : WebhookDelivery::STATUS_RETRYING,
            'attempts' => $nextAttempts,
            'response_status' => $statusCode,
            'response_body' => $responseBody,
            'error_message' => $errorMessage,
            'duration_ms' => $durationMs,
        ]);

        $failures = $endpoint->consecutive_failures + 1;
        $threshold = max(1, (int) $endpoint->circuit_breaker_threshold);
        $updates = ['consecutive_failures' => $failures];

        if ($failures >= $threshold && $endpoint->is_active) {
            $updates['is_active'] = false;
            $updates['disabled_at'] = now();
            $updates['disabled_reason'] = "Circuit breaker terbuka setelah {$failures} kegagalan beruntun.";

            UnifiedAuditLogger::record(
                stream: SystemAuditLog::STREAM_SYSTEM,
                action: 'webhook.circuit_breaker_opened',
                subject: $endpoint,
                metadata: ['consecutive_failures' => $failures, 'last_error' => $errorMessage],
                module: 'webhooks',
                severity: 'warning',
            );
        }

        $endpoint->update($updates);
    }
}
