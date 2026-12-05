<?php

declare(strict_types=1);

namespace App\Services\System;

use App\Models\System\IpBlacklist;
use App\Models\System\Session;
use App\Models\System\SystemAuditLog;
use App\Models\User;
use App\Platform\Audit\UnifiedAuditLogger;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

class SecurityCenterService
{
    /**
     * Get 2FA Adoption metrics.
     *
     * @return array{total_users: int, enabled_count: int, percentage: float|int}
     */
    public function getTwoFactorAdoptionMetrics(): array
    {
        $totalUsers = User::count();
        if ($totalUsers === 0) {
            return [
                'total_users' => 0,
                'enabled_count' => 0,
                'percentage' => 0,
            ];
        }

        $enabledCount = User::whereNotNull('two_factor_secret')->count();

        return [
            'total_users' => $totalUsers,
            'enabled_count' => $enabledCount,
            'percentage' => round(($enabledCount / $totalUsers) * 100, 1),
        ];
    }

    /**
     * Block an IP address manually via FirewallService with immediate cache invalidation.
     */
    public function blockIp(
        string $ipAddress,
        string $reason = 'Manually blocked by Admin',
        ?Carbon $blockedUntil = null,
        ?int $createdBy = null
    ): IpBlacklist {
        $record = app(FirewallService::class)->blockIp(
            ipAddress: $ipAddress,
            reason: $reason,
            blockedUntil: $blockedUntil,
            createdBy: $createdBy,
            source: 'manual',
        );

        if (! $record instanceof IpBlacklist) {
            throw new InvalidArgumentException("IP {$ipAddress} berada dalam daftar allowlist/whitelist dan tidak dapat diblokir.");
        }

        return $record;
    }

    /**
     * Unblock an IP address.
     */
    public function unblockIp(string $ipAddress): bool
    {
        return app(FirewallService::class)->unblock($ipAddress);
    }

    /**
     * Unlock a user account whose `locked_until` was triggered by failed logins.
     */
    public function unlockAccount(User $actor, int $userId): User
    {
        if (! $actor->hasRole('SUPER-ADMIN') && ! $actor->can('security.center.manage')) {
            throw new AuthorizationException('Anda tidak memiliki izin untuk membuka kunci akun.');
        }

        $target = User::findOrFail($userId);
        $target->forceFill(['locked_until' => null])->save();

        try {
            Cache::forget("auth:failed_attempts:user:{$target->id}");
        } catch (\Throwable) {
        }

        $this->recordAudit(
            action: 'account.unlocked',
            severity: 'info',
            actor: $actor,
            subjectType: User::class,
            subjectId: (string) $target->id,
            subjectLabel: $target->email ?? $target->username,
            metadata: [
                'unlocked_user_id' => $target->id,
                'unlocked_email' => $target->email,
            ]
        );

        return $target;
    }

    /**
     * Get active sessions for a user from database.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getActiveSessions(int $userId): array
    {
        return Session::where('user_id', $userId)
            ->orderBy('last_activity', 'desc')
            ->get()
            ->toArray();
    }

    /**
     * Terminate a specific session with anti-IDOR and role hierarchy enforcement.
     *
     * @throws AuthorizationException
     */
    public function terminateSessionForActor(User $actor, int $userId, string $sessionId): bool
    {
        $isSelf = $actor->id === $userId;
        if (! $isSelf && ! $actor->hasRole('SUPER-ADMIN') && ! $actor->can('security.sessions.manage') && ! $actor->can('security.center.manage')) {
            throw new AuthorizationException('Anda tidak memiliki izin security.sessions.manage untuk menghentikan sesi pengguna lain.');
        }

        if (! $isSelf && ! $actor->hasRole('SUPER-ADMIN')) {
            $targetUser = User::with('roles')->find($userId);
            if ($targetUser instanceof User && ($targetUser->hasRole('SUPER-ADMIN') || $targetUser->highestRoleLevel() >= $actor->highestRoleLevel())) {
                throw new AuthorizationException('Tidak diizinkan menghentikan sesi milik pengguna dengan level otoritas lebih tinggi atau setara.');
            }
        }

        $deleted = false;
        if (Schema::hasTable('sessions')) {
            $deleted = DB::table('sessions')
                ->where('id', $sessionId)
                ->where('user_id', $userId)
                ->delete() > 0;
        }

        try {
            $removedFromRedis = Redis::srem('active_sessions:user:'.$userId, $sessionId);
            if ((int) $removedFromRedis > 0) {
                $deleted = true;
            }
        } catch (\Throwable) {
            // Graceful degradation when Redis is unavailable (NFR-REL-001)
        }

        $this->recordAudit(
            action: 'session.terminated',
            severity: 'warning',
            actor: $actor,
            subjectType: Session::class,
            subjectId: $sessionId,
            subjectLabel: "User #{$userId}",
            metadata: [
                'target_user_id' => $userId,
                'session_id' => $sessionId,
            ]
        );

        return $deleted;
    }

    /**
     * Terminate a specific session (delegates to actor-checked path when authenticated).
     */
    public function terminateSession(int $userId, string $sessionId): bool
    {
        $actor = auth()->user();
        if ($actor instanceof User) {
            return $this->terminateSessionForActor($actor, $userId, $sessionId);
        }

        $deleted = false;
        if (Schema::hasTable('sessions')) {
            $deleted = DB::table('sessions')
                ->where('id', $sessionId)
                ->where('user_id', $userId)
                ->delete() > 0;
        }

        try {
            Redis::srem('active_sessions:user:'.$userId, $sessionId);
        } catch (\Throwable) {
        }

        return $deleted;
    }

    /**
     * Terminate all sessions for a user.
     */
    public function terminateAllSessions(int $userId): void
    {
        if (Schema::hasTable('sessions')) {
            DB::table('sessions')
                ->where('user_id', $userId)
                ->delete();
        }

        try {
            Redis::del('active_sessions:user:'.$userId);
        } catch (\Throwable) {
        }
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    protected function recordAudit(
        string $action,
        string $severity,
        User $actor,
        string $subjectType,
        string $subjectId,
        ?string $subjectLabel = null,
        array $metadata = []
    ): void {
        try {
            if (class_exists(UnifiedAuditLogger::class)) {
                UnifiedAuditLogger::record(
                    stream: SystemAuditLog::STREAM_SECURITY,
                    action: $action,
                    subject: [
                        'type' => $subjectType,
                        'id' => $subjectId,
                        'label' => $subjectLabel ?? $subjectId,
                    ],
                    metadata: $metadata,
                    module: 'security_center',
                    status: 'success',
                    severity: $severity,
                    actor: $actor,
                );

                return;
            }

            if (Schema::hasTable('system_audit_logs')) {
                SystemAuditLog::create([
                    'stream' => 'SECURITY',
                    'module' => 'security_center',
                    'action' => $action,
                    'status' => 'success',
                    'severity' => $severity,
                    'actor_id' => $actor->id,
                    'actor_type' => User::class,
                    'actor_name' => $actor->name,
                    'actor_role' => $actor->role_name,
                    'subject_type' => $subjectType,
                    'subject_id' => $subjectId,
                    'subject_label' => $subjectLabel,
                    'ip_address' => request()?->ip(),
                    'user_agent' => request()?->userAgent() ?? 'Admin Security Center',
                    'metadata' => $metadata,
                    'occurred_at' => now(),
                ]);
            }
        } catch (\Throwable) {
        }
    }
}
