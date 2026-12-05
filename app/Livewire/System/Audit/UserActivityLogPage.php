<?php

declare(strict_types=1);

namespace App\Livewire\System\Audit;

use App\Models\User;
use App\Platform\Audit\SystemAuditLog;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use App\Traits\WithCustomPagination;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class UserActivityLogPage extends Component
{
    use WithCustomPagination;
    use WithProgressiveDeferredLoad;

    public string $actorFilter = '';

    public string $streamFilter = '';

    public string $severityFilter = '';

    public ?int $selectedLogId = null;

    public bool $showInspectModal = false;

    public function mount(): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        if (! $user->hasRole('SUPER-ADMIN') && ! Gate::allows('audit.logs.view')) {
            abort(403, 'Anda tidak memiliki izin mengakses Log Aktivitas Pengguna.');
        }

        $this->mountWithProgressiveDeferredLoad();
    }

    public function updatedTextSearch(): void
    {
        $this->resetPage();
    }

    public function updatedActorFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStreamFilter(): void
    {
        $this->resetPage();
    }

    public function updatedSeverityFilter(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->textSearch = '';
        $this->actorFilter = '';
        $this->streamFilter = '';
        $this->severityFilter = '';
        $this->resetPage();
    }

    public function inspectLog(int $id): void
    {
        $this->selectedLogId = $id;
        $this->showInspectModal = true;
    }

    public function closeInspectModal(): void
    {
        $this->showInspectModal = false;
        $this->selectedLogId = null;
    }

    public function search(): Builder
    {
        $query = SystemAuditLog::query()
            ->whereNotNull('actor_id')
            ->orderByDesc('occurred_at')
            ->orderByDesc('id');

        if ($this->actorFilter !== '') {
            $query->where('actor_id', (int) $this->actorFilter);
        }

        if ($this->streamFilter !== '') {
            $query->where('stream', $this->streamFilter);
        }

        if ($this->severityFilter !== '') {
            $query->where('severity', $this->severityFilter);
        }

        if (trim((string) $this->textSearch) !== '') {
            $term = '%'.strtolower(trim((string) $this->textSearch)).'%';
            $query->where(static function (Builder $sub) use ($term): void {
                $sub->whereRaw('LOWER(action) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(summary) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(COALESCE(actor_name, \'\')) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(COALESCE(actor_email, \'\')) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(COALESCE(ip_address, \'\')) LIKE ?', [$term]);
            });
        }

        return $query;
    }

    public function render()
    {
        $logs = null;
        $metrics = [
            'total' => 0,
            'today' => 0,
            'unique_actors' => 0,
            'warning_or_critical' => 0,
        ];
        $actorOptions = [];
        $selectedLog = null;

        if ($this->readyToLoad) {
            $logs = $this->search()->paginate($this->perPage);

            $todayStart = now()->startOfDay()->toDateTimeString();
            $stats = SystemAuditLog::query()
                ->whereNotNull('actor_id')
                ->selectRaw('COUNT(*) as total_count')
                ->selectRaw('COUNT(DISTINCT actor_id) as unique_actors_count')
                ->selectRaw('SUM(CASE WHEN occurred_at >= ? THEN 1 ELSE 0 END) as today_count', [$todayStart])
                ->selectRaw("SUM(CASE WHEN severity IN ('WARNING', 'CRITICAL') THEN 1 ELSE 0 END) as warn_count")
                ->first();

            $metrics = [
                'total' => (int) ($stats->total_count ?? 0),
                'today' => (int) ($stats->today_count ?? 0),
                'unique_actors' => (int) ($stats->unique_actors_count ?? 0),
                'warning_or_critical' => (int) ($stats->warn_count ?? 0),
            ];

            $actorOptions = DB::table('users')
                ->select('id', 'name', 'email')
                ->orderBy('name')
                ->limit(150)
                ->get()
                ->map(static fn (object $u): array => [
                    'value' => (string) $u->id,
                    'label' => trim((string) $u->name).' ('.(string) $u->email.')',
                ])
                ->all();

            if ($this->showInspectModal && $this->selectedLogId !== null) {
                $selectedLog = SystemAuditLog::query()
                    ->whereNotNull('actor_id')
                    ->find($this->selectedLogId);
            }
        }

        return view('livewire.system.audit.user-activity-log-page', [
            'logs' => $logs,
            'metrics' => $metrics,
            'actorOptions' => $actorOptions,
            'selectedLog' => $selectedLog,
            'streamOptions' => [
                ['value' => '', 'label' => 'Semua Stream'],
                ['value' => SystemAuditLog::STREAM_USER_ACTIVITY, 'label' => 'User Activity'],
                ['value' => SystemAuditLog::STREAM_AUTH, 'label' => 'Auth'],
                ['value' => SystemAuditLog::STREAM_IAM, 'label' => 'IAM'],
                ['value' => SystemAuditLog::STREAM_SECURITY, 'label' => 'Security'],
                ['value' => SystemAuditLog::STREAM_DATA_DIFF, 'label' => 'Data Diff'],
                ['value' => SystemAuditLog::STREAM_SENSITIVE_ACCESS, 'label' => 'Sensitive Access'],
                ['value' => SystemAuditLog::STREAM_SYSTEM, 'label' => 'System'],
            ],
            'severityOptions' => [
                ['value' => '', 'label' => 'Semua Severity'],
                ['value' => 'INFO', 'label' => 'INFO'],
                ['value' => 'WARNING', 'label' => 'WARNING'],
                ['value' => 'CRITICAL', 'label' => 'CRITICAL'],
            ],
        ])->layout('layouts.base')->layoutData([
            'title' => 'Log Aktivitas Pengguna',
        ]);
    }
}
