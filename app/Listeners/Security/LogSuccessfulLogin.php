<?php

declare(strict_types=1);

namespace App\Listeners\Security;

use App\Models\System\SystemAuditLog;
use App\Models\User;
use App\Platform\Audit\UnifiedAuditLogger;
use App\Services\System\DeviceService;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Schema;

class LogSuccessfulLogin
{
    public function handle(Login $event): void
    {
        $request = request();
        $user = $event->user;
        $sessionId = session()->getId();
        $userAgent = $request?->userAgent();
        $parsed = app(DeviceService::class)->parseUserAgent($userAgent);
        $isBot = is_string($userAgent) && $userAgent !== '' && preg_match('/bot|crawl|spider|curl|wget|python|postman/i', $userAgent) === 1;

        $metadata = [
            'email' => $user->email ?? null,
            'session_id' => $sessionId,
            'guard' => $event->guard ?? 'web',
            'ip_address' => $request?->ip(),
            'device_type' => $isBot ? 'bot' : strtolower($parsed['device']),
            'browser' => $parsed['browser'],
            'os' => $parsed['platform'],
        ];

        try {
            if (class_exists(UnifiedAuditLogger::class)) {
                UnifiedAuditLogger::record(
                    stream: SystemAuditLog::STREAM_SECURITY,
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
                    'stream' => 'SECURITY',
                    'module' => 'auth',
                    'action' => 'login_success',
                    'status' => 'success',
                    'severity' => 'info',
                    'actor_id' => $user->id ?? null,
                    'actor_type' => $user instanceof User ? User::class : null,
                    'actor_name' => $user->name ?? null,
                    'ip_address' => $request?->ip(),
                    'user_agent' => $userAgent,
                    'session_id' => $sessionId,
                    'metadata' => $metadata,
                    'occurred_at' => now(),
                ]);
            }
        } catch (\Throwable) {
            // Do not interrupt login if audit logging fails
        }

        try {
            Redis::sadd('active_sessions:user:'.$user->id, $sessionId);
            Redis::expire('active_sessions:user:'.$user->id, (int) config('session.lifetime', 120) * 60);
        } catch (\Throwable) {
            // Graceful degradation when Redis is unavailable (NFR-REL-001)
        }
    }
}
