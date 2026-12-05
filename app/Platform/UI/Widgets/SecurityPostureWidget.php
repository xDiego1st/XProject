<?php

declare(strict_types=1);

namespace App\Platform\UI\Widgets;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Route;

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
        $row = self::coreTelemetrySnapshot();
        $blockedIps = (int) ($row->blocked_ips ?? 0);
        $activeSessions = (int) ($row->active_sessions ?? 0);
        $alerts24h = (int) ($row->alerts_24h ?? 0);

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
