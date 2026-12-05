<?php

declare(strict_types=1);

namespace App\Livewire\Platform\Audit;

use App\Platform\Audit\SystemAuditLog;
use App\Platform\UI\Traits\WithCustomPagination;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use App\Platform\UI\Traits\WithTableFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

class MyActivityLog extends Component
{
    use WithCustomPagination;
    use WithProgressiveDeferredLoad;
    use WithTableFilter;

    #[Url(as: 'stream')]
    public string $activeStream = 'ALL';

    public string $filter_module = '';

    public string $filter_action = '';

    public string $filter_date_from = '';

    public string $filter_date_to = '';

    public bool $showDetailModal = false;

    #[Locked]
    public ?int $selectedLogId = null;

    public function mount(): void
    {
        abort_unless(auth()->check(), 403);

        $this->mountWithProgressiveDeferredLoad();
        $this->mountTableFilter();

        if (! in_array(strtoupper($this->activeStream), $this->allowedStreams(), true)) {
            $this->activeStream = 'ALL';
        } else {
            $this->activeStream = strtoupper($this->activeStream);
        }

        $this->sortColumn = 'occurred_at';
        $this->sortDirection = 'desc';
        $this->order = 'desc';
    }

    /**
     * @return array<int, string>
     */
    protected function allowedStreams(): array
    {
        return ['ALL', SystemAuditLog::STREAM_AUTH, SystemAuditLog::STREAM_USER_ACTIVITY, SystemAuditLog::STREAM_DATA_DIFF, SystemAuditLog::STREAM_SECURITY];
    }

    public function switchStream(string $stream): void
    {
        abort_unless(auth()->check(), 403);

        $normalized = strtoupper(trim($stream));
        if (! in_array($normalized, $this->allowedStreams(), true)) {
            $normalized = 'ALL';
        }

        $this->activeStream = $normalized;
        $this->resetSelect();
        $this->resetPage();
    }

    public function updated(string $propertyName): void
    {
        $this->updatedWithTableFilter($propertyName);
    }

    public function updatedOrder(): void
    {
        $this->sortDirection = $this->order === 'asc' ? 'asc' : 'desc';
        $this->resetPage();
    }

    /**
     * @return array<string, mixed>
     */
    protected function filterDefinitions(): array
    {
        return [
            'filter_module' => [
                'field' => 'module',
                'operator' => 'like',
            ],
            'filter_action' => [
                'field' => 'action',
                'operator' => 'like',
            ],
            'filter_date_from' => [
                'type' => 'callback',
                'callback' => function (Builder $query, mixed $value): void {
                    $str = trim((string) $value);
                    if ($str === '') {
                        return;
                    }
                    try {
                        $query->where('occurred_at', '>=', Carbon::parse($str)->startOfDay());
                    } catch (\Throwable) {
                    }
                },
            ],
            'filter_date_to' => [
                'type' => 'callback',
                'callback' => function (Builder $query, mixed $value): void {
                    $str = trim((string) $value);
                    if ($str === '') {
                        return;
                    }
                    try {
                        $query->where('occurred_at', '<=', Carbon::parse($str)->endOfDay());
                    } catch (\Throwable) {
                    }
                },
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function filterFields(): array
    {
        return [
            [
                'key' => 'filter_module',
                'label' => 'Modul',
                'type' => 'text',
                'placeholder' => 'Contoh: auth, profile...',
                'col' => 'col-md-3 col-sm-6',
            ],
            [
                'key' => 'filter_action',
                'label' => 'Aktivitas',
                'type' => 'text',
                'placeholder' => 'Contoh: login_success, updated...',
                'col' => 'col-md-3 col-sm-6',
            ],
            [
                'key' => 'filter_date_from',
                'label' => 'Dari Tanggal',
                'type' => 'date',
                'placeholder' => 'YYYY-MM-DD',
                'col' => 'col-md-3 col-sm-6',
            ],
            [
                'key' => 'filter_date_to',
                'label' => 'Sampai Tanggal',
                'type' => 'date',
                'placeholder' => 'YYYY-MM-DD',
                'col' => 'col-md-3 col-sm-6',
            ],
        ];
    }

    public function search(): Builder
    {
        $actorId = auth()->id();

        $query = SystemAuditLog::query()
            ->forActor($actorId)
            ->stream($this->activeStream);

        $search = trim((string) $this->textSearch);
        if ($search !== '') {
            $likeOp = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $query->where(function (Builder $q) use ($search, $likeOp): void {
                $q->where('module', $likeOp, "%{$search}%")
                    ->orWhere('action', $likeOp, "%{$search}%")
                    ->orWhere('subject_label', $likeOp, "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%");
            });
        }

        $query = $this->applyFilters($query);

        $direction = ($this->order === 'asc' || $this->sortDirection === 'asc') ? 'asc' : 'desc';

        return $query
            ->orderBy('occurred_at', $direction)
            ->orderBy('id', $direction);
    }

    public function viewDetail(int $logId): void
    {
        abort_unless(auth()->check(), 403);

        $log = SystemAuditLog::query()
            ->forActor(auth()->id())
            ->find($logId);

        if (! $log) {
            return;
        }

        $this->selectedLogId = (int) $log->id;
        $this->showDetailModal = true;
    }

    public function closeDetailModal(): void
    {
        $this->showDetailModal = false;
        $this->selectedLogId = null;
    }

    public function render()
    {
        $hasTable = Schema::hasTable('system_audit_logs');
        $actorId = auth()->id();

        if (! $this->readyToLoad || ! $hasTable || ! $actorId) {
            $data = new LengthAwarePaginator([], 0, (int) ($this->perPage ?: 10));
            $totalCount = 0;
            $todayCount = 0;
        } else {
            $data = $this->search()->paginate((int) ($this->perPage ?: 10));
            $totalCount = SystemAuditLog::query()->forActor($actorId)->count();
            $todayCount = SystemAuditLog::query()
                ->forActor($actorId)
                ->where('occurred_at', '>=', now()->startOfDay())
                ->where('occurred_at', '<=', now()->endOfDay())
                ->count();
        }

        $selectedLog = ($this->showDetailModal && $this->selectedLogId !== null && $hasTable && $actorId)
            ? SystemAuditLog::query()->forActor($actorId)->find($this->selectedLogId)
            : null;

        return view('livewire.platform.audit.my-activity-log', [
            'data' => $data,
            'selectedLog' => $selectedLog,
            'totalCount' => $totalCount,
            'todayCount' => $todayCount,
            'streams' => $this->allowedStreams(),
        ])
            ->layout('layouts.base')
            ->layoutData(['title' => 'Aktivitas Saya — '.config('platform.name', 'ProjectStarter')]);
    }
}
