<?php

declare(strict_types=1);

namespace App\Listeners\Security;

use App\Models\System\SystemAuditLog;
use App\Models\User;
use App\Platform\Audit\UnifiedAuditLogger;
use App\Platform\Security\SecurityPolicyEnforcer;
use App\Services\System\DeviceService;
use App\Services\System\FirewallService;
use Illuminate\Auth\Events\Failed;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use WeakMap;

class LogFailedLogin
{
    /**
     * Deduplicate duplicate listener registrations (explicit + auto-discovery) per event instance.
     *
     * @var WeakMap<object, bool>|null
     */
    private static ?WeakMap $handledEvents = null;

    public function handle(Failed $event): void
    {
        self::$handledEvents ??= new WeakMap;
        if (isset(self::$handledEvents[$event])) {
            return;
        }
        self::$handledEvents[$event] = true;

        $request = request();
        $ip = $request?->ip();
        $userAgent = $request?->userAgent();
        $enforcer = app(SecurityPolicyEnforcer::class);
        $maxAttempts = $enforcer->maxLoginAttempts();
        $lockoutMinutes = method_exists($enforcer, 'lockoutMinutes')
            ? $enforcer->lockoutMinutes()
            : $enforcer->lockoutDurationMinutes();
        $autoBlockIp = $enforcer->autoBlockIp();

        $user = $event->user instanceof User ? $event->user : null;
        $email = $event->credentials['email'] ?? $user?->email ?? null;
        $deviceInfo = $this->resolveDeviceInfo($userAgent);

        $this->recordAudit(
            stream: SystemAuditLog::STREAM_AUTH,
            action: 'login_failed',
            status: 'failed',
            severity: 'warning',
            ip: $ip,
            userAgent: $userAgent,
            user: $user,
            metadata: array_merge($deviceInfo, [
                'email' => $email,
                'guard' => $event->guard ?? 'web',
                'ip_address' => $ip,
                'failure_reason' => 'Invalid credentials',
            ]),
        );

        // Enforce per-user lockout if Failed event carries a User directly (non-Fortify path)
        if ($user instanceof User) {
            try {
                $userKey = "auth:failed_attempts:user:{$user->id}";
                $userAttempts = (int) Cache::get($userKey, 0) + 1;
                Cache::put($userKey, $userAttempts, $lockoutMinutes * 60);

                if ($userAttempts >= $maxAttempts) {
                    $user->forceFill([
                        'locked_until' => now()->addMinutes($lockoutMinutes),
                    ])->save();
                }
            } catch (\Throwable) {
            }
        }

        // Brute-force IP detection respecting IamSetting max_login_attempts & auto_block_ip
        if ($ip && $autoBlockIp) {
            try {
                $cacheKey = 'failed_login_attempts:'.$ip;
                $attempts = (int) Cache::increment($cacheKey);

                if ($attempts === 1) {
                    Cache::put($cacheKey, 1, now()->addMinutes($lockoutMinutes));
                }

                if ($attempts >= $maxAttempts) {
                    app(FirewallService::class)->blockIp(
                        ipAddress: $ip,
                        reason: 'Auto-blocked due to multiple failed login attempts (Brute-force detection).',
                        blockedUntil: now()->addMinutes($lockoutMinutes),
                        source: 'auto_bruteforce',
                    );

                    $this->recordAudit(
                        stream: SystemAuditLog::STREAM_SECURITY,
                        action: 'brute_force_blocked',
                        status: 'blocked',
                        severity: 'critical',
                        ip: $ip,
                        userAgent: $userAgent,
                        user: $user,
                        metadata: array_merge($deviceInfo, [
                            'email' => $email,
                            'ip_address' => $ip,
                            'attempts' => $attempts,
                            'threshold' => $maxAttempts,
                            'lockout_minutes' => $lockoutMinutes,
                            'failure_reason' => 'Auto-blocked due to brute-force threshold',
                        ]),
                    );
                }
            } catch (\Throwable $e) {
                Log::warning('LogFailedLogin brute-force IP auto-block encountered an error.', [
                    'ip' => $ip,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * @return array{device_type: string, browser: string, os: string}
     */
    protected function resolveDeviceInfo(?string $userAgent): array
    {
        $parsed = app(DeviceService::class)->parseUserAgent($userAgent);
        $isBot = is_string($userAgent) && $userAgent !== '' && preg_match('/bot|crawl|spider|curl|wget|python|postman/i', $userAgent) === 1;

        return [
            'device_type' => $isBot ? 'bot' : strtolower($parsed['device']),
            'browser' => $parsed['browser'],
            'os' => $parsed['platform'],
        ];
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    protected function recordAudit(
        string $stream,
        string $action,
        string $status,
        string $severity,
        ?string $ip,
        ?string $userAgent,
        ?User $user = null,
        array $metadata = []
    ): void {
        try {
            if (class_exists(UnifiedAuditLogger::class)) {
                $subjectLabel = (string) ($metadata['email'] ?? $ip ?? 'guest');

                UnifiedAuditLogger::record(
                    stream: $stream,
                    action: $action,
                    subject: [
                        'type' => User::class,
                        'id' => $user instanceof User ? (string) $user->id : null,
                        'label' => $subjectLabel,
                    ],
                    metadata: $metadata,
                    module: 'auth',
                    status: $status,
                    severity: $severity,
                    actor: $user,
                );

                return;
            }

            if (Schema::hasTable('system_audit_logs')) {
                SystemAuditLog::create([
                    'stream' => $stream,
                    'module' => 'auth',
                    'action' => $action,
                    'status' => $status,
                    'severity' => $severity,
                    'actor_id' => $user?->id,
                    'actor_type' => $user instanceof User ? User::class : null,
                    'actor_name' => $user?->name,
                    'ip_address' => $ip,
                    'user_agent' => $userAgent,
                    'metadata' => $metadata,
                    'occurred_at' => now(),
                ]);
            }
        } catch (\Throwable) {
        }
    }
}
