<?php

declare(strict_types=1);

namespace App\Platform\UI\Widgets;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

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
        $pending = Schema::hasTable('jobs') ? (int) DB::table('jobs')->count() : 0;
        $failed = Schema::hasTable('failed_jobs') ? (int) DB::table('failed_jobs')->count() : 0;
        $runningTasks = Schema::hasTable('scheduled_task_logs')
            ? (int) DB::table('scheduled_task_logs')->whereIn('status', ['pending', 'running', 'queued'])->count()
            : 0;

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
