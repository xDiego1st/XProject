<?php

declare(strict_types=1);

namespace App\Services\System;

use App\Models\System\Session;
use App\Models\System\SystemAuditLog;
use App\Models\User;
use App\Platform\Audit\UnifiedAuditLogger;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Schema;

class DeviceService
{
    /**
     * Force logout a session by ID with strict anti-IDOR and role hierarchy protection.
     *
     * @throws AuthorizationException
     */
    public function forceLogoutForActor(User $actor, string $sessionId): bool
    {
        if (! Schema::hasTable('sessions')) {
            return false;
        }

        $session = DB::table('sessions')->where('id', $sessionId)->first();
        if (! $session) {
            return false;
        }

        $sessionUserId = $session->user_id !== null ? (int) $session->user_id : null;
        $isSelf = $sessionUserId !== null && $sessionUserId === (int) $actor->id;

        if (! $isSelf) {
            $canManage = $actor->hasRole('SUPER-ADMIN')
                || $actor->can('security.sessions.manage')
                || $actor->can('security.center.manage');

            if (! $canManage) {
                throw new AuthorizationException('Anda tidak memiliki izin security.sessions.manage untuk menghentikan sesi pengguna lain.');
            }

            if ($sessionUserId !== null && ! $actor->hasRole('SUPER-ADMIN')) {
                $targetUser = User::find($sessionUserId);
                if ($targetUser instanceof User && ($targetUser->hasRole('SUPER-ADMIN') || $targetUser->highestRoleLevel() >= $actor->highestRoleLevel())) {
                    throw new AuthorizationException('Dilarang menghentikan sesi milik pengguna dengan level otoritas lebih tinggi atau setara.');
                }
            }
        }

        $deleted = DB::table('sessions')->where('id', $sessionId)->delete() > 0;

        if ($sessionUserId !== null) {
            try {
                Redis::srem('active_sessions:user:'.$sessionUserId, $sessionId);
            } catch (\Throwable) {
                // Graceful degradation when Redis is unavailable (NFR-REL-001)
            }
        }

        $this->recordTerminationAudit($actor, $sessionId, $sessionUserId);

        return $deleted;
    }

    /**
     * Force logout a session by ID (uses authenticated actor enforcement when available).
     */
    public function forceLogout(string $sessionId): int|bool
    {
        $actor = auth()->user();
        if ($actor instanceof User) {
            return $this->forceLogoutForActor($actor, $sessionId);
        }

        return DB::table('sessions')->where('id', $sessionId)->delete();
    }

    /**
     * Parse raw user agent into clean readable client info
     *
     * @return array{platform: string, browser: string, device: string, icon: string}
     */
    public function parseUserAgent(?string $ua): array
    {
        if (empty($ua)) {
            return [
                'platform' => 'Unknown',
                'browser' => 'Unknown',
                'device' => 'Desktop',
                'icon' => 'ni-laptop',
            ];
        }

        $platform = 'Unknown';
        $icon = 'ni-laptop';
        if (stripos($ua, 'windows') !== false) {
            $platform = 'Windows';
            $icon = 'ni-laptop';
        } elseif (stripos($ua, 'iphone') !== false) {
            $platform = 'iOS (iPhone)';
            $icon = 'ni-mobile';
        } elseif (stripos($ua, 'ipad') !== false) {
            $platform = 'iPadOS';
            $icon = 'ni-tablet';
        } elseif (stripos($ua, 'macintosh') !== false || stripos($ua, 'mac os x') !== false) {
            $platform = 'macOS';
            $icon = 'ni-laptop';
        } elseif (stripos($ua, 'android') !== false) {
            $platform = 'Android';
            $icon = 'ni-mobile';
        } elseif (stripos($ua, 'linux') !== false) {
            $platform = 'Linux';
            $icon = 'ni-server';
        }

        $browser = 'Web Browser';
        if (stripos($ua, 'edg') !== false) {
            $browser = 'Microsoft Edge';
        } elseif (stripos($ua, 'chrome') !== false || stripos($ua, 'crios') !== false) {
            $browser = 'Google Chrome';
        } elseif (stripos($ua, 'firefox') !== false || stripos($ua, 'fxios') !== false) {
            $browser = 'Mozilla Firefox';
        } elseif (stripos($ua, 'safari') !== false && stripos($ua, 'chrome') === false) {
            $browser = 'Apple Safari';
        } elseif (stripos($ua, 'opera') !== false || stripos($ua, 'opr') !== false) {
            $browser = 'Opera';
        }

        $device = 'Desktop';
        if (stripos($ua, 'mobile') !== false || stripos($ua, 'android') !== false || stripos($ua, 'iphone') !== false) {
            $device = 'Mobile';
        } elseif (stripos($ua, 'tablet') !== false || stripos($ua, 'ipad') !== false) {
            $device = 'Tablet';
        }

        return [
            'platform' => $platform,
            'browser' => $browser,
            'device' => $device,
            'icon' => $icon,
        ];
    }

    protected function recordTerminationAudit(User $actor, string $sessionId, ?int $targetUserId): void
    {
        try {
            if (class_exists(UnifiedAuditLogger::class)) {
                app(UnifiedAuditLogger::class)->record(
                    action: 'session.terminated',
                    stream: 'SECURITY',
                    module: 'device_management',
                    status: 'success',
                    severity: 'warning',
                    subjectType: Session::class,
                    subjectId: $sessionId,
                    subjectLabel: $targetUserId ? "User #{$targetUserId}" : $sessionId,
                    metadata: [
                        'session_id' => $sessionId,
                        'target_user_id' => $targetUserId,
                    ],
                    actor: $actor,
                );

                return;
            }

            if (Schema::hasTable('system_audit_logs')) {
                SystemAuditLog::create([
                    'stream' => 'SECURITY',
                    'module' => 'device_management',
                    'action' => 'session.terminated',
                    'status' => 'success',
                    'severity' => 'warning',
                    'actor_id' => $actor->id,
                    'actor_type' => User::class,
                    'actor_name' => $actor->name,
                    'actor_role' => $actor->role_name,
                    'subject_type' => Session::class,
                    'subject_id' => $sessionId,
                    'subject_label' => $targetUserId ? "User #{$targetUserId}" : $sessionId,
                    'ip_address' => request()?->ip(),
                    'user_agent' => request()?->userAgent(),
                    'metadata' => [
                        'session_id' => $sessionId,
                        'target_user_id' => $targetUserId,
                    ],
                    'occurred_at' => now(),
                ]);
            }
        } catch (\Throwable) {
        }
    }
}
