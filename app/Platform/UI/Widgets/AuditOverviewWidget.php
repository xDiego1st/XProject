<?php

declare(strict_types=1);

namespace App\Platform\UI\Widgets;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Route;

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
        $row = self::coreTelemetrySnapshot();
        $todayAudit = (int) ($row->audit_today ?? 0);
        $criticalAudit = (int) ($row->audit_critical ?? 0);
        $pendingAccessRequests = (int) ($row->pending_access_requests ?? 0);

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
