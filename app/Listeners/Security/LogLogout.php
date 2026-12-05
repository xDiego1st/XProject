<?php

declare(strict_types=1);

namespace App\Listeners\Security;

use App\Models\System\SystemAuditLog;
use App\Models\User;
use App\Platform\Audit\UnifiedAuditLogger;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Schema;
use WeakMap;

class LogLogout
{
    /**
     * Deduplicate duplicate listener registrations (explicit + auto-discovery) per event instance.
     *
     * @var WeakMap<object, bool>|null
     */
    private static ?WeakMap $handledEvents = null;

    public function handle(Logout $event): void
    {
        self::$handledEvents ??= new WeakMap;
        if (isset(self::$handledEvents[$event])) {
            return;
        }
        self::$handledEvents[$event] = true;

        $request = request();
        $user = $event->user;

        if (! $user) {
            return;
        }

        $sessionId = session()->getId();

        try {
            if (class_exists(UnifiedAuditLogger::class)) {
                UnifiedAuditLogger::record(
                    stream: SystemAuditLog::STREAM_AUTH,
                    action: 'logout',
                    subject: $user instanceof User
                        ? [
                            'type' => User::class,
                            'id' => (string) $user->id,
                            'label' => (string) ($user->email ?? $user->name ?? $user->id),
                        ]
                        : null,
                    metadata: [
                        'session_id' => $sessionId,
                        'ip_address' => $request?->ip(),
                    ],
                    module: 'auth',
                    status: 'success',
                    severity: 'info',
                    actor: $user instanceof User ? $user : null,
                );
            } elseif (Schema::hasTable('system_audit_logs')) {
                SystemAuditLog::create([
                    'stream' => SystemAuditLog::STREAM_AUTH,
                    'module' => 'auth',
                    'action' => 'logout',
                    'status' => 'success',
                    'severity' => 'info',
                    'actor_id' => $user->id ?? null,
                    'actor_type' => $user instanceof User ? User::class : null,
                    'actor_name' => $user->name ?? null,
                    'ip_address' => $request?->ip(),
                    'user_agent' => $request?->userAgent(),
                    'session_id' => $sessionId,
                    'occurred_at' => now(),
                ]);
            }
        } catch (\Throwable) {
            // Do not interrupt logout if audit logging fails
        }

        try {
            Redis::srem('active_sessions:user:'.$user->id, $sessionId);
        } catch (\Throwable) {
            // Graceful degradation when Redis is unavailable (NFR-REL-001)
        }
    }
}
