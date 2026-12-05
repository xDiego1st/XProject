<?php

declare(strict_types=1);

namespace App\Platform\UI\Widgets;

use App\Platform\Audit\SystemAuditLog;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

class SecurityPostureWidget extends AbstractDashboardWidget
{
    public function key(): string
    {
        return 'core.security_posture';
    }

    public function title(): string
    {
        return 'Postur Keamanan & Sesi';
    }

    public function order(): int
    {
        return 20;
    }

    /**
     * @return array<int, string>
     */
    public function requiredPermissions(): array
    {
        return ['security.view', 'security.manage', 'menu.security_center'];
    }

    /**
     * @return array<string, mixed>
     */
    public function data(?Authenticatable $user = null): array
    {
        $blockedIps = 0;
        $activeSessions = 0;
        $alerts24h = 0;

        if (Schema::hasTable('blocked_ips')) {
            $blockedIps = (int) DB::table('blocked_ips')
                ->where(function ($q): void {
                    $q->whereNull('blocked_until')->orWhere('blocked_until', '>', now());
                })
                ->count();
        }

        if (Schema::hasTable('sessions')) {
            $activeSessions = (int) DB::table('sessions')
                ->whereNotNull('user_id')
                ->where('last_activity', '>=', now()->subMinutes((int) config('session.lifetime', 120))->timestamp)
                ->count();
        }

        if (Schema::hasTable('system_audit_logs')) {
            $alerts24h = (int) SystemAuditLog::query()
                ->where('stream', SystemAuditLog::STREAM_SECURITY)
                ->whereIn('severity', ['warning', 'error', 'critical'])
                ->where('occurred_at', '>=', now()->subDay())
                ->count();
        }

        return [
            'icon' => 'ni-shield-check',
            'accent' => 'rose',
            'subtitle' => 'Pemblokiran firewall IP, sesi aktif, dan insiden 24 jam',
            'action_url' => Route::has('admin.system.security.index') ? route('admin.system.security.index') : null,
            'action_label' => 'Security Center',
            'metrics' => [
                ['label' => 'Sesi Aktif', 'value' => number_format($activeSessions), 'tone' => 'emerald'],
                ['label' => 'IP Diblokir', 'value' => number_format($blockedIps), 'tone' => $blockedIps > 0 ? 'amber' : 'slate'],
                ['label' => 'Alert 24j', 'value' => number_format($alerts24h), 'tone' => $alerts24h > 0 ? 'rose' : 'emerald'],
            ],
        ];
    }
}
