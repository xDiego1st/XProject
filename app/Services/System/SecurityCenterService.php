<?php

declare(strict_types=1);

namespace App\Services\System;

use App\Models\System\IpBlacklist;
use App\Models\System\SystemAuditLog;
use App\Models\User;
use App\Platform\Audit\UnifiedAuditLogger;
use App\Platform\Security\SessionInventoryService;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Cache;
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
     * Get active sessions for a user from database (delegates to canonical SessionInventoryService).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getActiveSessions(int $userId): array
    {
        $user = User::find($userId);
        if (! $user instanceof User) {
            return [];
        }

        return app(SessionInventoryService::class)
            ->queryPersonalSessions($user)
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
        return app(SessionInventoryService::class)->terminateSession($actor, $sessionId, $userId);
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

        return app(SessionInventoryService::class)->revokeSessionSystem($userId, $sessionId);
    }

    /**
     * Terminate all sessions for a user.
     */
    public function terminateAllSessions(int $userId): void
    {
        app(SessionInventoryService::class)->terminateAllSessions($userId);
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
