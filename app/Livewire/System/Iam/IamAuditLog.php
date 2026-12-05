<?php

declare(strict_types=1);

namespace App\Livewire\System\Iam;

use App\Platform\Audit\SystemAuditLog;
use App\Platform\UI\Traits\WithCustomPagination;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

class IamAuditLog extends Component
{
    use WithCustomPagination;
    use WithProgressiveDeferredLoad;

    public string $severityFilter = '';

    #[Locked]
    public ?int $inspectingLogId = null;

    public function mount(): void
    {
        Gate::authorize('iam.view');
        $this->mountWithProgressiveDeferredLoad();
    }

    public function updatedSeverityFilter(): void
    {
        $this->resetPage();
    }

    public function updatedTextSearch(): void
    {
        $this->resetPage();
    }

    public function inspectLog(int $logId): void
    {
        Gate::authorize('iam.view');
        $this->inspectingLogId = $logId;
    }

    public function closeInspectModal(): void
    {
        $this->inspectingLogId = null;
    }

    public function search(): Builder
    {
        $driver = DB::connection()->getDriverName();
        $likeOp = $driver === 'pgsql' ? 'ilike' : 'like';

        $query = SystemAuditLog::query()
            ->where('stream', SystemAuditLog::STREAM_IAM);

        if ($this->severityFilter !== '') {
            $query->where('severity', $this->severityFilter);
        }

        if (! empty($this->textSearch)) {
            $term = '%'.trim((string) $this->textSearch).'%';
            $query->where(function (Builder $q) use ($likeOp, $term): void {
                $q
                    ->where('action', $likeOp, $term)
                    ->orWhere('module', $likeOp, $term)
                    ->orWhere('actor_name', $likeOp, $term)
                    ->orWhere('target_label', $likeOp, $term)
                    ->orWhere('ip_address', $likeOp, $term);
            });
        }

        return $query->orderByDesc('occurred_at')->orderByDesc('id');
    }

    public function render(): View
    {
        Gate::authorize('iam.view');

        $metrics = [
            'total' => 0,
            'today' => 0,
            'warning_or_critical' => 0,
        ];

        $data = null;
        $inspectedLog = null;

        if ($this->readyToLoad) {
            $todayStart = now()->startOfDay()->format('Y-m-d H:i:s');
            $todayEnd = now()->endOfDay()->format('Y-m-d H:i:s');

            $base = SystemAuditLog::query()->where('stream', SystemAuditLog::STREAM_IAM);
            $metrics['total'] = (clone $base)->count();
            $metrics['today'] = (clone $base)->whereBetween('occurred_at', [$todayStart, $todayEnd])->count();
            $metrics['warning_or_critical'] = (clone $base)->whereIn('severity', ['warning', 'error', 'critical'])->count();

            $data = $this->search()->paginate(max(1, (int) $this->perPage));
            $this->totalData = $data->total();

            if ($this->inspectingLogId !== null) {
                $inspectedLog = SystemAuditLog::query()
                    ->where('stream', SystemAuditLog::STREAM_IAM)
                    ->find($this->inspectingLogId);
            }
        }

        return view('livewire.system.iam.iam-audit-log', [
            'metrics' => $metrics,
            'data' => $data,
            'inspectedLog' => $inspectedLog,
        ])->layout('layouts.base')->layoutData(['title' => 'Audit Log IAM']);
    }
}
