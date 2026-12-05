<?php

declare(strict_types=1);

namespace App\Platform\TaskQueue;

use App\Models\Notification;
use App\Models\User;
use App\Platform\Audit\SystemAuditLog;
use App\Platform\Audit\UnifiedAuditLogger;
use App\Platform\Security\UrlSafetyValidator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Reusable cooldown-protected anomaly alerting service for SUPER-ADMIN (NFR-OBS-003).
 * Prevents alert storms during dead-worker loops, queue backlogs, or DB contention.
 */
class AnomalyAlertService
{
    public const DEFAULT_COOLDOWN_SECONDS = 900; // 15 minutes

    /**
     * Send a cooldown-protected anomaly alert to SUPER-ADMIN users, application log, and audit ledger.
     *
     * @param  array<string, mixed>  $context
     */
    public function alertSuperAdmins(
        string $fingerprint,
        string $title,
        string $message,
        array $context = [],
        int $cooldownSeconds = self::DEFAULT_COOLDOWN_SECONDS,
        string $category = 'system_anomaly',
        ?string $actionUrl = null
    ): bool {
        $cleanFingerprint = preg_replace('/[^a-zA-Z0-9_\-:.]/', '_', trim($fingerprint)) ?: 'generic_anomaly';
        $cooldownKey = $this->cooldownCacheKey($cleanFingerprint);

        try {
            $acquired = Cache::add($cooldownKey, now()->toIso8601String(), max(1, $cooldownSeconds));
        } catch (Throwable) {
            $acquired = true;
        }

        if (! $acquired) {
            return false;
        }

        Log::warning("[AnomalyAlert] {$title}: {$message}", array_merge($context, [
            'fingerprint' => $cleanFingerprint,
            'category' => $category,
        ]));

        try {
            if (Schema::hasTable('system_audit_logs')) {
                UnifiedAuditLogger::record(
                    stream: SystemAuditLog::STREAM_SYSTEM,
                    action: 'ANOMALY_ALERT_TRIGGERED',
                    subject: ['type' => 'AnomalyAlert', 'id' => $cleanFingerprint, 'label' => $title],
                    metadata: array_merge($context, [
                        'category' => $category,
                        'message' => $message,
                        'cooldown_seconds' => $cooldownSeconds,
                    ]),
                    module: 'task_queue',
                    status: 'warning',
                    severity: 'warning'
                );
            }
        } catch (Throwable) {
            // Non-blocking audit record
        }

        $this->notifySuperAdmins($title, $message, $category, $actionUrl);
        $this->dispatchAlertWebhook($cleanFingerprint, $title, $message, $category, $context);

        return true;
    }

    /**
     * Optionally deliver anomaly alert to an external Slack/Teams/Generic webhook with SSRF & HMAC protection.
     *
     * @param  array<string, mixed>  $context
     */
    protected function dispatchAlertWebhook(
        string $fingerprint,
        string $title,
        string $message,
        string $category,
        array $context = []
    ): void {
        $url = trim((string) (config('observability.alert_webhook.url') ?? ''));
        if ($url === '' || ! UrlSafetyValidator::isSafeExternalUrl($url)) {
            return;
        }

        $payload = [
            'event' => 'platform.anomaly_alert',
            'app' => (string) config('app.name', 'ProjectStarter'),
            'env' => (string) config('app.env', 'production'),
            'fingerprint' => $fingerprint,
            'category' => $category,
            'title' => $title,
            'text' => "[{$title}] {$message}",
            'message' => $message,
            'context' => $context,
            'timestamp' => now()->toIso8601String(),
        ];

        try {
            $json = json_encode($payload, JSON_THROW_ON_ERROR);
            $headers = ['Content-Type' => 'application/json'];
            $secret = trim((string) (config('observability.alert_webhook.secret') ?? ''));
            if ($secret !== '') {
                $headers['X-Platform-Alert-Signature'] = 'sha256='.hash_hmac('sha256', $json, $secret);
            }

            Http::timeout(max(1, (int) config('observability.alert_webhook.timeout_seconds', 5)))
                ->withHeaders($headers)
                ->withBody($json, 'application/json')
                ->post($url);
        } catch (Throwable $e) {
            Log::debug('[AnomalyAlertService] Outbound alert webhook delivery failed: '.$e->getMessage());
        }
    }

    public function isInCooldown(string $fingerprint): bool
    {
        $cleanFingerprint = preg_replace('/[^a-zA-Z0-9_\-:.]/', '_', trim($fingerprint)) ?: 'generic_anomaly';

        try {
            return Cache::has($this->cooldownCacheKey($cleanFingerprint));
        } catch (Throwable) {
            return false;
        }
    }

    public function clearCooldown(string $fingerprint): void
    {
        $cleanFingerprint = preg_replace('/[^a-zA-Z0-9_\-:.]/', '_', trim($fingerprint)) ?: 'generic_anomaly';

        try {
            Cache::forget($this->cooldownCacheKey($cleanFingerprint));
        } catch (Throwable) {
            // Ignore cache failure
        }
    }

    protected function cooldownCacheKey(string $fingerprint): string
    {
        return "platform:anomaly_alert:cooldown:{$fingerprint}";
    }

    protected function notifySuperAdmins(string $title, string $message, string $category, ?string $actionUrl): void
    {
        try {
            if (! Schema::hasTable('notifications') || ! Schema::hasTable('users') || ! Schema::hasTable('roles')) {
                return;
            }

            $superAdmins = User::role('SUPER-ADMIN')->get(['id']);
            if ($superAdmins->isEmpty()) {
                return;
            }

            $resolvedUrl = $actionUrl;
            if ($resolvedUrl === null) {
                try {
                    $resolvedUrl = route('admin.system.queue.index', absolute: false);
                } catch (Throwable) {
                    $resolvedUrl = '/system/queue-monitor';
                }
            }

            foreach ($superAdmins as $admin) {
                Notification::create([
                    'user_id' => $admin->id,
                    'type' => 'user',
                    'category' => $category,
                    'title' => $title,
                    'body' => $message,
                    'action_url' => $resolvedUrl,
                    'is_read' => false,
                ]);
            }
        } catch (Throwable $e) {
            Log::debug('[AnomalyAlertService] Gagal mengirim notifikasi SUPER-ADMIN: '.$e->getMessage());
        }
    }
}
