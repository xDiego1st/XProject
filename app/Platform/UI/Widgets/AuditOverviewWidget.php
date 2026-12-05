<?php

declare(strict_types=1);

namespace App\Platform\UI\Widgets;

use App\Platform\Audit\SystemAuditLog;
use App\Platform\Iam\IamAccessRequest;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

class AuditOverviewWidget extends AbstractDashboardWidget
{
    public function key(): string
    {
        return 'core.audit_overview';
    }

    public function title(): string
    {
        return 'Governance & Audit Ledger';
    }

    public function order(): int
    {
        return 40;
    }

    /**
     * @return array<int, string>
     */
    public function requiredPermissions(): array
    {
        return ['audit.logs.view', 'iam.view', 'iam.manage'];
    }

    /**
     * @return array<string, mixed>
     */
    public function data(?Authenticatable $user = null): array
    {
        $todayAudit = 0;
        $criticalAudit = 0;
        $pendingAccessRequests = 0;

        if (Schema::hasTable('system_audit_logs')) {
            $today = now()->startOfDay();
            $row = SystemAuditLog::query()
                ->where('occurred_at', '>=', $today)
                ->selectRaw("COUNT(*) as total, SUM(CASE WHEN severity IN ('error', 'critical') THEN 1 ELSE 0 END) as critical_cnt")
                ->first();
            $todayAudit = (int) ($row->total ?? 0);
            $criticalAudit = (int) ($row->critical_cnt ?? 0);
        }

        if (Schema::hasTable('iam_access_requests')) {
            $pendingAccessRequests = (int) IamAccessRequest::query()->pending()->count();
        }

        return [
            'icon' => 'ni-shield-star',
            'accent' => 'emerald',
            'subtitle' => 'Jejak audit hari ini, insiden kritis, dan antrean review IAM',
            'action_url' => Route::has('admin.system.audit.index') ? route('admin.system.audit.index') : null,
            'action_label' => 'Buka Audit Trail',
            'metrics' => [
                ['label' => 'Log Hari Ini', 'value' => number_format($todayAudit), 'tone' => 'indigo'],
                ['label' => 'Event Kritis', 'value' => number_format($criticalAudit), 'tone' => $criticalAudit > 0 ? 'rose' : 'emerald'],
                ['label' => 'Review IAM', 'value' => number_format($pendingAccessRequests), 'tone' => $pendingAccessRequests > 0 ? 'amber' : 'slate'],
            ],
        ];
    }
}
