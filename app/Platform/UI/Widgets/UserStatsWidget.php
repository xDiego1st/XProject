<?php

declare(strict_types=1);

namespace App\Platform\UI\Widgets;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Route;

class UserStatsWidget extends AbstractDashboardWidget
{
    public function key(): string
    {
        return 'core.user_stats';
    }

    public function title(): string
    {
        return 'Ringkasan Identitas & Akun';
    }

    public function order(): int
    {
        return 10;
    }

    /**
     * @return array<int, string>
     */
    public function requiredPermissions(): array
    {
        return ['user.view', 'users.view', 'users.manage'];
    }

    /**
     * @return array<string, mixed>
     */
    public function data(?Authenticatable $user = null): array
    {
        $row = self::coreTelemetrySnapshot();
        $total = (int) ($row->users_total ?? 0);
        $suspended = (int) ($row->users_suspended ?? 0);
        $twoFa = (int) ($row->users_two_fa ?? 0);

        return [
            'icon' => 'ni-users',
            'accent' => 'indigo',
            'subtitle' => 'Total pengguna aktif, akun ditangguhkan, dan adopsi 2FA',
            'action_url' => Route::has('admin.users.index') ? route('admin.users.index', ['role' => 'ALL']) : null,
            'action_label' => 'Kelola Pengguna',
            'metrics' => [
                ['label' => 'Total Akun', 'value' => number_format($total), 'tone' => 'indigo'],
                ['label' => 'Proteksi 2FA', 'value' => number_format($twoFa), 'tone' => 'emerald'],
                ['label' => 'Ditangguhkan', 'value' => number_format($suspended), 'tone' => $suspended > 0 ? 'rose' : 'slate'],
            ],
        ];
    }
}
