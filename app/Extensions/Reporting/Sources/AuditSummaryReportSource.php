<?php

declare(strict_types=1);

namespace App\Extensions\Reporting\Sources;

use App\Models\User;
use App\Platform\Audit\SystemAuditLog;
use App\Platform\Contracts\ReportSourceContract;
use Illuminate\Support\Facades\Schema;

class AuditSummaryReportSource implements ReportSourceContract
{
    public function key(): string
    {
        return 'audit_logs';
    }

    public function label(): string
    {
        return 'Ringkasan Audit Trail';
    }

    public function description(): string
    {
        return 'Rekapitulasi kejadian audit terpadu per stream, aksi, modul, severity, dan correlation ID.';
    }

    public function requiredPermission(): string
    {
        return 'audit.logs.view';
    }

    public function canAccess(User $user): bool
    {
        return $user->hasRole('SUPER-ADMIN') || $user->can('audit.logs.view');
    }

    /**
     * @return array<string, string>
     */
    public function columns(): array
    {
        return [
            'id' => 'Audit ID',
            'occurred_at' => 'Waktu Kejadian',
            'stream' => 'Stream',
            'action' => 'Aksi',
            'module' => 'Modul',
            'severity' => 'Severity',
            'correlation_id' => 'Correlation ID',
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return iterable<int, array<string, mixed>>
     */
    public function rows(User $actor, array $filters = []): iterable
    {
        if (! Schema::hasTable('system_audit_logs')) {
            return;
        }

        $query = SystemAuditLog::query()
            ->select(['id', 'occurred_at', 'stream', 'action', 'module', 'severity', 'correlation_id'])
            ->orderByDesc('occurred_at')
            ->limit(2000);

        if (! empty($filters['date_from'])) {
            $query->where('occurred_at', '>=', (string) $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $query->where('occurred_at', '<=', (string) $filters['date_to'].' 23:59:59');
        }

        foreach ($query->cursor() as $row) {
            yield [
                'id' => $row->id,
                'occurred_at' => $row->occurred_at?->format('Y-m-d H:i:s') ?? '',
                'stream' => (string) $row->stream,
                'action' => (string) $row->action,
                'module' => (string) ($row->module ?? '-'),
                'severity' => (string) ($row->severity ?? 'info'),
                'correlation_id' => (string) ($row->correlation_id ?? '-'),
            ];
        }
    }
}
