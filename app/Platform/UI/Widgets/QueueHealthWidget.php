<?php

declare(strict_types=1);

namespace App\Platform\UI\Widgets;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Route;

class QueueHealthWidget extends AbstractDashboardWidget
{
    public function key(): string
    {
        return 'core.queue_health';
    }

    public function title(): string
    {
        return 'Antrean & Background Tasks';
    }

    public function order(): int
    {
        return 30;
    }

    /**
     * @return array<int, string>
     */
    public function requiredPermissions(): array
    {
        return ['queue.view', 'queue.manage', 'menu.system_center'];
    }

    /**
     * @return array<string, mixed>
     */
    public function data(?Authenticatable $user = null): array
    {
        $row = self::coreTelemetrySnapshot();
        $pending = (int) ($row->jobs_pending ?? 0);
        $failed = (int) ($row->jobs_failed ?? 0);
        $runningTasks = (int) ($row->tasks_running ?? 0);

        return [
            'icon' => 'ni-layers',
            'accent' => 'amber',
            'subtitle' => 'Status antrean worker, failed jobs, dan Scheduler Task V.1.0',
            'action_url' => Route::has('admin.system.queue.index') ? route('admin.system.queue.index') : null,
            'action_label' => 'Queue Monitor',
            'metrics' => [
                ['label' => 'Pending Jobs', 'value' => number_format($pending), 'tone' => 'indigo'],
                ['label' => 'Failed Jobs', 'value' => number_format($failed), 'tone' => $failed > 0 ? 'rose' : 'emerald'],
                ['label' => 'Task Berjalan', 'value' => number_format($runningTasks), 'tone' => 'amber'],
            ],
        ];
    }
}
