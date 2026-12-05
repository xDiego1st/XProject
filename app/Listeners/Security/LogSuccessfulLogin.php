<?php

declare(strict_types=1);

namespace App\Listeners\Security;

use App\Models\Notification;
use App\Models\System\SystemAuditLog;
use App\Models\User;
use App\Platform\Audit\UnifiedAuditLogger;
use App\Platform\Security\SecurityPolicyEnforcer;
use App\Services\System\DeviceService;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Schema;
use WeakMap;

class LogSuccessfulLogin
{
    /**
     * Deduplicate duplicate listener registrations (explicit + auto-discovery) per event instance.
     *
     * @var WeakMap<object, bool>|null
     */
    private static ?WeakMap $handledEvents = null;

    public function handle(Login $event): void
    {
        self::$handledEvents ??= new WeakMap;
        if (isset(self::$handledEvents[$event])) {
            return;
        }
        self::$handledEvents[$event] = true;

        $request = request();
        $user = $event->user;
        $sessionId = session()->getId();
        $userAgent = $request?->userAgent();
        $parsed = app(DeviceService::class)->parseUserAgent($userAgent);
        $isBot = is_string($userAgent) && $userAgent !== '' && preg_match('/bot|crawl|spider|curl|wget|python|postman/i', $userAgent) === 1;
        $ip = $request?->ip();

        // Bind session IP and initial activity timestamp for strict_session_ip & session_timeout_minutes
        if ($request && $request->hasSession()) {
            $request->session()->put('_security_ip', (string) $ip);
            $request->session()->put('_security_last_activity', time());
        }

        $metadata = [
            'email' => $user->email ?? null,
            'session_id' => $sessionId,
            'guard' => $event->guard ?? 'web',
            'ip_address' => $ip,
            'device_type' => $isBot ? 'bot' : strtolower($parsed['device']),
            'browser' => $parsed['browser'],
            'os' => $parsed['platform'],
        ];

        try {
            if (class_exists(UnifiedAuditLogger::class)) {
                UnifiedAuditLogger::record(
                    stream: SystemAuditLog::STREAM_AUTH,
                    action: 'login_success',
                    subject: $user instanceof User
                        ? [
                            'type' => User::class,
                            'id' => (string) $user->id,
                            'label' => (string) ($user->email ?? $user->name ?? $user->id),
                        ]
                        : null,
                    metadata: $metadata,
                    module: 'auth',
                    status: 'success',
                    severity: 'info',
                    actor: $user instanceof User ? $user : null,
                );
            } elseif (Schema::hasTable('system_audit_logs')) {
                SystemAuditLog::create([
                    'stream' => SystemAuditLog::STREAM_AUTH,
                    'module' => 'auth',
                    'action' => 'login_success',
                    'status' => 'success',
                    'severity' => 'info',
                    'actor_id' => $user->id ?? null,
                    'actor_type' => $user instanceof User ? User::class : null,
                    'actor_name' => $user->name ?? null,
                    'ip_address' => $ip,
                    'user_agent' => $userAgent,
                    'session_id' => $sessionId,
                    'metadata' => $metadata,
                    'occurred_at' => now(),
                ]);
            }
        } catch (\Throwable) {
            // Do not interrupt login if audit logging fails
        }

        // Enforce login_alert_notification policy
        try {
            $enforcer = app(SecurityPolicyEnforcer::class);
            if ($user instanceof User && $enforcer->loginAlertNotification() && Schema::hasTable('notifications')) {
                $browser = $parsed['browser'] ?? 'Unknown Browser';
                $os = $parsed['platform'] ?? 'Unknown OS';
                $ipLabel = $ip ?: 'unknown';

                Notification::create([
                    'user_id' => $user->id,
                    'title' => 'Aktivitas Login Baru Terdeteksi',
                    'keterangan' => "Akun Anda baru saja login dari IP {$ipLabel} menggunakan {$browser} ({$os}) pada ".now()->format('d/m/Y H:i').'.',
                    'url' => '/account/my-activity',
                    'type' => 'user',
                ]);
            }
        } catch (\Throwable) {
            // Do not interrupt login if notification write fails
        }

        try {
            $timeoutSeconds = app(SecurityPolicyEnforcer::class)->sessionTimeoutMinutes() * 60;
            Redis::sadd('active_sessions:user:'.$user->id, $sessionId);
            Redis::expire('active_sessions:user:'.$user->id, $timeoutSeconds);
        } catch (\Throwable) {
            // Graceful degradation when Redis is unavailable (NFR-REL-001)
        }
    }
}
