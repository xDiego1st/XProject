<?php

declare(strict_types=1);

namespace App\Platform\UI\Widgets;

use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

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
        $total = 0;
        $suspended = 0;
        $twoFa = 0;

        if (Schema::hasTable('users')) {
            $row = User::query()
                ->selectRaw('COUNT(*) as total, SUM(CASE WHEN status_account = 0 THEN 1 ELSE 0 END) as suspended, COUNT(two_factor_secret) as two_fa')
                ->first();

            $total = (int) ($row->total ?? 0);
            $suspended = (int) ($row->suspended ?? 0);
            $twoFa = (int) ($row->two_fa ?? 0);
        }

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
