<?php

declare(strict_types=1);

namespace App\Platform\Security;

use App\Models\System\Session;
use App\Models\System\SystemAuditLog;
use App\Models\User;
use App\Platform\Audit\UnifiedAuditLogger;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Schema;

/**
 * Session Inventory & Anti-IDOR Revocation Service (FR-SEC-003).
 *
 * Strictly separates personal self-service sessions (`where('user_id', auth()->id())`)
 * from administrative session inventory (`security.sessions.manage`) with hierarchy protection
 * preventing non-SUPER-ADMIN actors from revoking SUPER-ADMIN or equal/higher level sessions.
 */
class SessionInventoryService
{
    public function canManageAllSessions(?User $actor): bool
    {
        if (! $actor instanceof User) {
            return false;
        }

        return $actor->hasRole('SUPER-ADMIN')
            || $actor->can('security.sessions.manage')
            || $actor->can('security.center.manage');
    }

    /**
     * Personal session query strictly scoped to the given user.
     */
    public function queryPersonalSessions(User $user): Builder
    {
        return Session::query()
            ->where('user_id', $user->id)
            ->orderByDesc('last_activity');
    }

    /**
     * Admin session inventory query. Falls back to personal scope if actor lacks `security.sessions.manage`.
     */
    public function queryInventory(User $actor): Builder
    {
        $query = Session::query()
            ->with(['user.roles'])
            ->whereNotNull('user_id');

        if (! $this->canManageAllSessions($actor)) {
            $query->where('user_id', $actor->id);
        }

        return $query;
    }

    /**
     * Check whether `$actor` is authorized to revoke `$targetSession` (with role hierarchy guard).
     */
    public function canRevokeSession(User $actor, Session $targetSession): bool
    {
        if ((int) $targetSession->user_id === (int) $actor->id) {
            return true;
        }

        if (! $this->canManageAllSessions($actor)) {
            return false;
        }

        $targetUser = $targetSession->user ?? User::with('roles')->find($targetSession->user_id);
        if (! $targetUser instanceof User) {
            return true;
        }

        if ($actor->hasRole('SUPER-ADMIN')) {
            return true;
        }

        // Non-SUPER-ADMIN CANNOT revoke a SUPER-ADMIN or any user at equal/higher role level
        if ($targetUser->hasRole('SUPER-ADMIN')) {
            return false;
        }

        return $actor->highestRoleLevel() > $targetUser->highestRoleLevel();
    }

    /**
     * Revoke a personal session belonging strictly to `$actor`.
     */
    public function revokePersonalSession(User $actor, string $sessionId): bool
    {
        if (! Schema::hasTable('sessions')) {
            return false;
        }

        $deleted = DB::table('sessions')
            ->where('id', $sessionId)
            ->where('user_id', $actor->id)
            ->delete();

        $this->removeFromRedisInventory($actor->id, $sessionId);

        return $deleted > 0;
    }

    /**
     * Revoke a target session as administrator with permission + hierarchy enforcement.
     *
     * @throws AuthorizationException
     */
    public function terminateSession(User $actor, string $sessionId, ?int $expectedUserId = null): bool
    {
        $session = Schema::hasTable('sessions')
            ? Session::with('user.roles')->find($sessionId)
            : null;

        if (! $session) {
            if (! $this->canManageAllSessions($actor) && ($expectedUserId === null || $expectedUserId !== (int) $actor->id)) {
                throw new AuthorizationException('Anda tidak memiliki izin security.sessions.manage untuk menghentikan sesi pengguna lain.');
            }

            if ($expectedUserId !== null && $expectedUserId !== (int) $actor->id && ! $actor->hasRole('SUPER-ADMIN')) {
                $targetUser = User::with('roles')->find($expectedUserId);
                if ($targetUser instanceof User && ($targetUser->hasRole('SUPER-ADMIN') || $targetUser->highestRoleLevel() >= $actor->highestRoleLevel())) {
                    throw new AuthorizationException('Akses ditolak: Anda tidak dapat menghentikan sesi akun SUPER-ADMIN atau level otoritas setara/lebih tinggi.');
                }
            }

            if ($expectedUserId !== null) {
                $this->removeFromRedisInventory($expectedUserId, $sessionId);
            }

            return false;
        }

        if (! $this->canRevokeSession($actor, $session)) {
            $this->recordAudit(
                action: 'session.terminate_denied',
                actor: $actor,
                targetUserId: (int) $session->user_id,
                sessionId: $sessionId,
                status: 'denied',
                severity: 'warning',
            );

            throw new AuthorizationException('Akses ditolak: Anda tidak memiliki izin atau tidak dapat menghentikan sesi SUPER-ADMIN / pengguna dengan level otoritas lebih tinggi.');
        }

        $targetUserId = (int) $session->user_id;
        $deleted = DB::table('sessions')->where('id', $sessionId)->delete() > 0;
        $this->removeFromRedisInventory($targetUserId, $sessionId);

        $this->recordAudit(
            action: 'session.terminated',
            actor: $actor,
            targetUserId: $targetUserId,
            sessionId: $sessionId,
            status: 'success',
            severity: 'info',
        );

        return $deleted;
    }

    /**
     * Bulk terminate multiple sessions while strictly enforcing permission & hierarchy per session.
     *
     * @param  array<int, string>  $sessionIds
     * @return array{terminated: int, denied: int}
     *
     * @throws AuthorizationException
     */
    public function bulkTerminateSessions(User $actor, array $sessionIds): array
    {
        if (! $this->canManageAllSessions($actor)) {
            throw new AuthorizationException('Anda tidak memiliki izin security.sessions.manage untuk menghentikan sesi pengguna.');
        }

        $sessions = Session::with('user.roles')->whereIn('id', $sessionIds)->get();
        $allowedIds = [];
        $deniedCount = 0;

        foreach ($sessions as $session) {
            if ($this->canRevokeSession($actor, $session)) {
                $allowedIds[] = $session->id;
                $this->removeFromRedisInventory((int) $session->user_id, (string) $session->id);
            } else {
                $deniedCount++;
            }
        }

        if ($allowedIds === [] && $deniedCount > 0) {
            throw new AuthorizationException('Seluruh sesi yang dipilih dilindungi oleh hierarki otoritas (SUPER-ADMIN / level lebih tinggi).');
        }

        $terminated = 0;
        if ($allowedIds !== []) {
            $terminated = DB::table('sessions')->whereIn('id', $allowedIds)->delete();

            $this->recordAudit(
                action: 'session.bulk_terminated',
                actor: $actor,
                targetUserId: null,
                sessionId: implode(',', array_slice($allowedIds, 0, 10)),
                status: 'success',
                severity: 'warning',
                extra: ['terminated_count' => $terminated, 'denied_count' => $deniedCount]
            );
        }

        return [
            'terminated' => $terminated,
            'denied' => $deniedCount,
        ];
    }

    /**
     * Terminate all sessions for a given user across DB and Redis inventory.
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
            // Graceful degradation when Redis is unavailable (NFR-REL-001)
        }
    }

    /**
     * Revoke a session directly without actor check (system/console fallback).
     */
    public function revokeSessionSystem(int $userId, string $sessionId): bool
    {
        $deleted = false;
        if (Schema::hasTable('sessions')) {
            $deleted = DB::table('sessions')
                ->where('id', $sessionId)
                ->where('user_id', $userId)
                ->delete() > 0;
        }

        $this->removeFromRedisInventory($userId, $sessionId);

        return $deleted;
    }

    private function removeFromRedisInventory(int $userId, string $sessionId): void
    {
        try {
            Redis::srem('active_sessions:user:'.$userId, $sessionId);
        } catch (\Throwable) {
            // Graceful degradation when Redis is unavailable (NFR-REL-001)
        }
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function recordAudit(
        string $action,
        User $actor,
        ?int $targetUserId,
        string $sessionId,
        string $status,
        string $severity,
        array $extra = [],
    ): void {
        try {
            $meta = array_merge($extra, [
                'target_user_id' => $targetUserId,
                'session_id' => $sessionId,
            ]);

            if (class_exists(UnifiedAuditLogger::class)) {
                UnifiedAuditLogger::record(
                    stream: SystemAuditLog::STREAM_SECURITY,
                    action: $action,
                    subject: ['type' => Session::class, 'id' => $sessionId, 'label' => $sessionId],
                    metadata: $meta,
                    module: 'security_sessions',
                    status: $status,
                    severity: $severity,
                    actor: $actor,
                );

                return;
            }

            if (Schema::hasTable('system_audit_logs')) {
                SystemAuditLog::create([
                    'stream' => SystemAuditLog::STREAM_SECURITY,
                    'module' => 'security_sessions',
                    'action' => $action,
                    'status' => $status,
                    'severity' => $severity,
                    'actor_id' => $actor->id,
                    'actor_name' => $actor->name,
                    'subject_type' => Session::class,
                    'subject_id' => $sessionId,
                    'metadata' => $meta,
                    'ip_address' => request()?->ip(),
                    'occurred_at' => now(),
                ]);
            }
        } catch (\Throwable) {
        }
    }
}
