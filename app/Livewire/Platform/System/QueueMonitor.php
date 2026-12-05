<?php

declare(strict_types=1);

namespace App\Livewire\Platform\System;

use App\Jobs\Tracked\BulkQueueMonitorActionJob;
use App\Platform\TaskQueue\WithJobProgress;
use App\Platform\UI\Traits\WithCustomPagination;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use App\Platform\UI\Traits\WithTableFilter;
use App\Policies\QueueMonitorPolicy;
use App\Services\System\QueueMonitorService;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class QueueMonitor extends Component
{
    use WithCustomPagination;
    use WithJobProgress;
    use WithProgressiveDeferredLoad;
    use WithTableFilter;

    public string $activeTab = 'all';

    public string $filter_queue = '';

    public string $filter_connection = '';

    public string $filter_period = '';

    /**
     * @var array<int, array{value: string, label: string}>
     */
    public array $queueOptions = [];

    /**
     * @var array<int, array{value: string, label: string}>
     */
    public array $connectionOptions = [];

    /**
     * @var array<int, array{value: string, label: string}>
     */
    public array $periodOptions = [];

    #[Locked]
    public ?string $activeJobId = null;

    public ?string $activeException = null;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $activeJobDetail = null;

    public string $lastRefreshedAt = '';

    public function mount(): void
    {
        if (! Gate::allows('system.queue.view') && ! Gate::allows('system.queue.manage')) {
            $this->authorize('viewAny', QueueMonitorPolicy::class);
        }

        $this->sortColumn = 'id';
        $this->sortDirection = 'desc';
        $this->order = 'desc';
        $this->lastRefreshedAt = now()->format('H:i:s');

        $this->queueOptions = [['value' => '', 'label' => 'Semua Queue']];
        $this->connectionOptions = [
            ['value' => '', 'label' => 'Semua Koneksi'],
            ['value' => 'redis', 'label' => 'redis'],
            ['value' => 'database', 'label' => 'database'],
        ];

        $this->periodOptions = [
            ['value' => '', 'label' => 'Semua Waktu'],
            ['value' => '1h', 'label' => '1 Jam Terakhir'],
            ['value' => '24h', 'label' => '24 Jam Terakhir'],
            ['value' => '7d', 'label' => '7 Hari Terakhir'],
            ['value' => '30d', 'label' => '30 Hari Terakhir'],
            ['value' => 'older_7d', 'label' => 'Lebih Lama dari 7 Hari'],
        ];
    }

    /**
     * @param  array<string, mixed>|null  $metrics
     */
    protected function syncFilterOptionLists(QueueMonitorService $service, ?array $metrics = null): void
    {
        $queueNames = $metrics !== null
            ? array_column($metrics['queues'] ?? [], 'name')
            : $service->getConfiguredQueues();

        $this->queueOptions = array_merge(
            [['value' => '', 'label' => 'Semua Queue']],
            array_map(
                static fn (string $q): array => ['value' => $q, 'label' => $q],
                $queueNames
            )
        );

        $connections = $service->getDistinctConnections();
        $this->connectionOptions = array_merge(
            [['value' => '', 'label' => 'Semua Koneksi']],
            array_map(
                static fn (string $c): array => ['value' => $c, 'label' => $c],
                $connections
            )
        );
    }

    public function filterDefinitions(): array
    {
        return [
            'filter_queue' => [],
            'filter_connection' => [],
            'filter_period' => [],
        ];
    }

    public function filterFields(): array
    {
        return [
            [
                'key' => 'filter_queue',
                'label' => 'Kanal Queue',
                'type' => 'select2',
                'options' => 'queueOptions',
                'optionValue' => 'value',
                'optionLabel' => 'label',
                'placeholder' => 'Semua Queue',
                'col' => 'col-md-4 col-sm-6',
            ],
            [
                'key' => 'filter_connection',
                'label' => 'Koneksi Driver',
                'type' => 'select2',
                'options' => 'connectionOptions',
                'optionValue' => 'value',
                'optionLabel' => 'label',
                'placeholder' => 'Semua Koneksi',
                'col' => 'col-md-4 col-sm-6',
            ],
            [
                'key' => 'filter_period',
                'label' => 'Rentang Waktu Gagal',
                'type' => 'select2',
                'options' => 'periodOptions',
                'optionValue' => 'value',
                'optionLabel' => 'label',
                'placeholder' => 'Semua Waktu',
                'col' => 'col-md-4 col-sm-12',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function bulkActionLabels(): array
    {
        return [
            'retry' => 'Coba Ulang (Retry) Terpilih',
            'delete' => 'Hapus Permanen Terpilih',
        ];
    }

    /**
     * @return array{textSearch: string, filter_queue: string, filter_connection: string, filter_period: string, excluded_ids: array<int, string>}
     */
    public function getCurrentFilterCriteria(bool $includeExcluded = false): array
    {
        return [
            'textSearch' => trim((string) $this->textSearch),
            'filter_queue' => trim($this->filter_queue),
            'filter_connection' => trim($this->filter_connection),
            'filter_period' => trim($this->filter_period),
            'excluded_ids' => ($includeExcluded && $this->selectAllMatching) ? $this->excludedIds : [],
        ];
    }

    protected function buildBaseQuery(bool $applyExclusions = false): Builder
    {
        return app(QueueMonitorService::class)->buildFilteredFailedJobsQuery(
            $this->getCurrentFilterCriteria($applyExclusions)
        );
    }

    protected function applySafeSorting(Builder $query): Builder
    {
        $allowedColumns = ['id', 'queue', 'connection', 'failed_at'];
        $column = in_array($this->sortColumn, $allowedColumns, true) ? $this->sortColumn : 'id';
        $direction = strtolower((string) $this->sortDirection) === 'asc' ? 'asc' : 'desc';

        $query->orderBy($column, $direction);

        if ($column !== 'id') {
            $query->orderBy('id', $direction);
        }

        return $query;
    }

    public function search(): Builder
    {
        return $this->applySafeSorting($this->buildBaseQuery());
    }

    /**
     * @return array<int, string>
     */
    protected function resolveCurrentPageIds(?string $pageName = null): array
    {
        return $this->currentPageIds();
    }

    /**
     * @return array<int, string>
     */
    protected function currentPageIds(): array
    {
        return (clone $this->search())
            ->forPage(max(1, (int) $this->getPage()), max(1, (int) ($this->perPage ?: 10)))
            ->pluck('id')
            ->map(static fn ($id): string => (string) $id)
            ->values()
            ->all();
    }

    public function updatedTextSearch(): void
    {
        $this->resetSelect();
        $this->resetPage();
    }

    public function updatedFilterQueue(): void
    {
        $this->activeTab = trim($this->filter_queue) !== '' ? trim($this->filter_queue) : 'all';
        $this->resetSelect();
        $this->resetPage();
    }

    public function updatedFilterConnection(): void
    {
        $this->resetSelect();
        $this->resetPage();
    }

    public function updatedFilterPeriod(): void
    {
        $this->resetSelect();
        $this->resetPage();
    }

    public function updatedOrder($value = null): void
    {
        $dir = strtolower((string) $value) === 'asc' ? 'asc' : 'desc';
        $this->order = $dir;
        $this->sortColumn = 'id';
        $this->sortDirection = $dir;

        $wasSelectAllMatching = (bool) $this->selectAllMatching;
        $preservedExcluded = $this->excludedIds;

        $this->resetPage();

        if ($wasSelectAllMatching) {
            $this->selectAllMatching = true;
            $this->excludedIds = $preservedExcluded;
            $this->syncSelectionForCurrentPage();
        } else {
            $this->resetSelect();
        }
    }

    public function sortBy($column): void
    {
        $allowed = ['id', 'queue', 'connection', 'failed_at'];
        if (! in_array($column, $allowed, true)) {
            return;
        }

        if ($this->sortColumn === $column) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortColumn = $column;
            $this->sortDirection = $column === 'id' || $column === 'failed_at' ? 'desc' : 'asc';
        }

        $this->order = $this->sortDirection;

        $wasSelectAllMatching = (bool) $this->selectAllMatching;
        $preservedExcluded = $this->excludedIds;

        $this->resetPage();

        if ($wasSelectAllMatching) {
            $this->selectAllMatching = true;
            $this->excludedIds = $preservedExcluded;
            $this->syncSelectionForCurrentPage();
        } else {
            $this->resetSelect();
        }
    }

    public function setQueueTab(string $queueKey): void
    {
        $cleanKey = trim($queueKey);
        $this->activeTab = $cleanKey !== '' ? $cleanKey : 'all';
        $this->filter_queue = $this->activeTab === 'all' ? '' : $this->activeTab;

        $this->resetSelect();
        $this->resetPage();
        $this->dispatch('qm-sync-filter-select2', queue: $this->filter_queue);
    }

    public function resetFilter(): void
    {
        $this->activeTab = 'all';
        $this->textSearch = '';
        $this->filter_queue = '';
        $this->filter_connection = '';
        $this->filter_period = '';

        $this->resetSelect();
        $this->resetPage();
        $this->dispatch('reset-select2');
    }

    public function refreshNow(): void
    {
        $this->lastRefreshedAt = now()->format('H:i:s');
    }

    #[On('reloadTable')]
    #[On('scheduler-task-finished')]
    #[On('refreshtable')]
    public function handleExternalRefresh(): void
    {
        $this->lastRefreshedAt = now()->format('H:i:s');
    }

    public function triggerRetry($id): void
    {
        $this->authorize('system.queue.manage');

        if (method_exists($this, 'alertEvent')) {
            $this->alertEvent(
                'warning',
                'Coba Ulang Job?',
                "Tindakan ini akan mengembalikan job ID {$id} ke dalam antrean untuk dieksekusi ulang.",
                'executeRetry',
                ['id' => (string) $id]
            );
        } else {
            $this->executeRetry(['id' => (string) $id]);
        }
    }

    public function triggerDelete($id): void
    {
        $this->authorize('system.queue.manage');

        if (method_exists($this, 'alertEvent')) {
            $this->alertEvent(
                'error',
                'Hapus Job?',
                "Job ID {$id} akan dihapus secara permanen dari daftar kegagalan.",
                'executeDelete',
                ['id' => (string) $id]
            );
        } else {
            $this->executeDelete(['id' => (string) $id]);
        }
    }

    public function viewException(string $jobId): void
    {
        if (! Gate::allows('system.queue.view') && ! Gate::allows('system.queue.manage')) {
            $this->authorize('viewAny', QueueMonitorPolicy::class);
        }

        $detail = app(QueueMonitorService::class)->getFailedJobDetail($jobId);
        $this->activeJobId = $detail['id'] ?? $jobId;
        $this->activeJobDetail = $detail;
        $this->activeException = $detail['exception'] ?? 'Tidak ada data stack trace.';

        $this->dispatch('open-exception-modal-view');
    }

    public function bulkRetry(): void
    {
        $this->authorize('system.queue.manage');

        $count = $this->resolveSelectedActionCount();
        if ($count === 0) {
            $this->alertMessage('warning', 'Peringatan', 'Tidak ada failed job yang dipilih untuk di-retry.');

            return;
        }

        if (method_exists($this, 'alertEvent')) {
            $scopeText = $this->selectAllMatching
                ? "seluruh {$count} failed jobs sesuai filter aktif"
                : "{$count} failed jobs terpilih";

            $this->alertEvent(
                'warning',
                'Coba Ulang Massal via Scheduler Task?',
                "Anda akan me-retry {$scopeText} secara asinkron di latar belakang menggunakan Scheduler Task V.1.0.",
                'executeBulkRetry',
                []
            );
        } else {
            $this->executeBulkRetry([]);
        }
    }

    public function bulkDelete(): void
    {
        $this->authorize('system.queue.manage');

        $count = $this->resolveSelectedActionCount();
        if ($count === 0) {
            $this->alertMessage('warning', 'Peringatan', 'Tidak ada failed job yang dipilih untuk dihapus.');

            return;
        }

        if (method_exists($this, 'alertEvent')) {
            $scopeText = $this->selectAllMatching
                ? "seluruh {$count} failed jobs sesuai filter aktif"
                : "{$count} failed jobs terpilih";

            $this->alertEvent(
                'error',
                'Hapus Massal via Scheduler Task?',
                "Anda akan menghapus permanen {$scopeText} di latar belakang menggunakan Scheduler Task V.1.0.",
                'executeBulkDelete',
                []
            );
        } else {
            $this->executeBulkDelete([]);
        }
    }

    public function triggerClearAll(): void
    {
        $this->authorize('system.queue.manage');

        $total = app(QueueMonitorService::class)->failedJobsTableQuery()->count();

        if (method_exists($this, 'alertEvent')) {
            $this->alertEvent(
                'error',
                'Bersihkan Semua Failed Jobs?',
                "Tindakan ini akan menghapus SEMUA ({$total}) antrean yang gagal secara asinkron via Scheduler Task V.1.0 dan tidak dapat dibatalkan.",
                'executeClearAll',
                []
            );
        } else {
            $this->executeClearAll([]);
        }
    }

    public function triggerRetryAll(): void
    {
        $this->authorize('system.queue.manage');

        $total = app(QueueMonitorService::class)->failedJobsTableQuery()->count();

        if (method_exists($this, 'alertEvent')) {
            $this->alertEvent(
                'warning',
                'Retry Semua Failed Jobs?',
                "Tindakan ini akan mengembalikan SEMUA ({$total}) antrean yang gagal ke dalam queue worker via Scheduler Task V.1.0.",
                'executeRetryAll',
                []
            );
        } else {
            $this->executeRetryAll([]);
        }
    }

    #[On('executeClearAll')]
    public function executeClearAll($data = []): void
    {
        $this->authorize('system.queue.manage');

        $total = app(QueueMonitorService::class)->failedJobsTableQuery()->count();
        if ($total === 0) {
            $this->resetSelect();
            $this->alertMessage('info', 'Info', 'Tidak ada failed job untuk dibersihkan.');

            return;
        }

        $this->dispatchBulkSchedulerTask(
            action: 'flush_all',
            ids: [],
            isAllMatching: true,
            filterCriteria: [],
            totalCount: $total,
            title: 'Scheduler Task V.1.0: Clear All Failed Jobs',
            message: "Membersihkan {$total} failed jobs di latar belakang..."
        );

        $this->resetSelect();
        $this->alertMessage(
            'info',
            'Tugas Latar Belakang Diluncurkan',
            "Pembersihan {$total} failed jobs sedang diproses oleh Scheduler Task V.1.0.",
            4000
        );
    }

    #[On('executeRetryAll')]
    public function executeRetryAll($data = []): void
    {
        $this->authorize('system.queue.manage');

        $total = app(QueueMonitorService::class)->failedJobsTableQuery()->count();
        if ($total === 0) {
            $this->resetSelect();
            $this->alertMessage('info', 'Info', 'Tidak ada failed job untuk di-retry.');

            return;
        }

        $this->dispatchBulkSchedulerTask(
            action: 'retry_all',
            ids: [],
            isAllMatching: true,
            filterCriteria: [],
            totalCount: $total,
            title: 'Scheduler Task V.1.0: Retry All Failed Jobs',
            message: "Mengembalikan {$total} failed jobs ke antrean worker..."
        );

        $this->resetSelect();
        $this->alertMessage(
            'info',
            'Tugas Latar Belakang Diluncurkan',
            "Retry {$total} failed jobs sedang diproses oleh Scheduler Task V.1.0.",
            4000
        );
    }

    #[On('executeRetry')]
    public function executeRetry($data = []): void
    {
        $this->authorize('system.queue.manage');

        $id = is_array($data) ? ($data['id'] ?? null) : $data;
        if (! $id) {
            return;
        }

        $service = app(QueueMonitorService::class);
        $record = $service->findFailedJobRecord((string) $id);
        $success = $record ? $service->retryJobRecord($record) : false;

        if ($success && $record) {
            $this->removeFromSelection((string) $record->id);
            if ($this->activeJobId === (string) $record->id) {
                $this->activeJobId = null;
                $this->activeJobDetail = null;
                $this->activeException = null;
                $this->dispatch('close-exception-modal-view');
            }
        }

        if (method_exists($this, 'alertMessage')) {
            if ($success) {
                $this->alertMessage('success', 'Berhasil', "Job ID {$id} berhasil dimasukkan kembali ke antrean.");
            } else {
                $this->alertMessage('error', 'Gagal', "Gagal me-retry Job ID {$id} atau data sudah tidak ditemukan.");
            }
        }
    }

    #[On('executeDelete')]
    public function executeDelete($data = []): void
    {
        $this->authorize('system.queue.manage');

        $id = is_array($data) ? ($data['id'] ?? null) : $data;
        if (! $id) {
            return;
        }

        $service = app(QueueMonitorService::class);
        $record = $service->findFailedJobRecord((string) $id);
        $success = $service->deleteJob((string) $id);

        if ($success && $record) {
            $this->removeFromSelection((string) $record->id);
            if ($this->activeJobId === (string) $record->id) {
                $this->activeJobId = null;
                $this->activeJobDetail = null;
                $this->activeException = null;
                $this->dispatch('close-exception-modal-view');
            }
        }

        if (method_exists($this, 'alertMessage')) {
            if ($success) {
                $this->alertMessage('success', 'Berhasil', "Job ID {$id} berhasil dihapus secara permanen.");
            } else {
                $this->alertMessage('error', 'Gagal', "Gagal menghapus Job ID {$id} atau data tidak ditemukan.");
            }
        }
    }

    public function bulkButton(): void
    {
        $this->authorize('system.queue.manage');

        if (empty($this->selected) && ! $this->selectAllMatching) {
            $this->alertMessage('warning', 'Peringatan', 'Pilih setidaknya satu failed job.');

            return;
        }

        if ($this->bulkAction === 'retry') {
            $this->bulkRetry();
        } elseif ($this->bulkAction === 'delete') {
            $this->bulkDelete();
        } else {
            $this->alertMessage('warning', 'Pilih Aksi Terlebih Dahulu', 'Silakan pilih aksi massal (Retry atau Hapus Permanen).');
        }
    }

    #[On('executeBulkRetry')]
    public function executeBulkRetry($data = []): void
    {
        $this->authorize('system.queue.manage');
        $this->runBulkSchedulerAction('retry');
    }

    #[On('executeBulkDelete')]
    public function executeBulkDelete($data = []): void
    {
        $this->authorize('system.queue.manage');
        $this->runBulkSchedulerAction('delete');
    }

    protected function runBulkSchedulerAction(string $action): void
    {
        $isAll = (bool) $this->selectAllMatching;
        $ids = $isAll
            ? []
            : array_values(array_unique(array_filter(
                array_map(static fn ($id): int => is_numeric($id) ? (int) $id : 0, (array) $this->selected),
                static fn (int $id): bool => $id > 0
            )));

        if (! $isAll && $ids === []) {
            $this->alertMessage('warning', 'Peringatan', 'Pilih setidaknya satu failed job terlebih dahulu.');

            return;
        }

        $filterCriteria = $this->getCurrentFilterCriteria(includeExcluded: true);
        $totalCount = $isAll ? $this->buildBaseQuery(applyExclusions: true)->count() : count($ids);

        if ($totalCount === 0) {
            $this->resetSelect();
            $this->alertMessage('warning', 'Info', 'Tidak ada failed job yang cocok untuk diproses.');

            return;
        }

        $actionLabel = $this->bulkActionLabels()[$action] ?? ucfirst($action);

        $this->dispatchBulkSchedulerTask(
            action: $action,
            ids: $ids,
            isAllMatching: $isAll,
            filterCriteria: $filterCriteria,
            totalCount: $totalCount,
            title: "Scheduler Task V.1.0: {$actionLabel}",
            message: "Memulai {$actionLabel} untuk {$totalCount} failed jobs..."
        );

        $this->resetSelect();
        $this->alertMessage(
            'info',
            'Tugas Latar Belakang Diluncurkan',
            "{$actionLabel} untuk {$totalCount} data sedang diproses oleh Scheduler Task V.1.0.",
            4000
        );
    }

    /**
     * @param  array<int, int>  $ids
     * @param  array<string, mixed>  $filterCriteria
     */
    protected function dispatchBulkSchedulerTask(
        string $action,
        array $ids,
        bool $isAllMatching,
        array $filterCriteria,
        int $totalCount,
        string $title,
        string $message
    ): void {
        $this->startJob(
            BulkQueueMonitorActionJob::class,
            [
                $action,
                $ids,
                $isAllMatching,
                $filterCriteria,
                (int) Auth::id(),
            ],
            [
                'title' => $title,
                'message' => $message,
                'total' => max(1, $totalCount),
                'tick_every' => 25,
            ],
            'bulk'
        );
    }

    protected function resolveSelectedActionCount(): int
    {
        if ($this->selectAllMatching) {
            return $this->buildBaseQuery(applyExclusions: true)->count();
        }

        return count(array_filter(
            array_map(static fn ($id): int => is_numeric($id) ? (int) $id : 0, (array) $this->selected),
            static fn (int $id): bool => $id > 0
        ));
    }

    protected function removeFromSelection(string $id): void
    {
        $this->selected = array_values(array_filter(
            array_map('strval', (array) $this->selected),
            static fn (string $item): bool => $item !== $id
        ));
        $this->updatedSelected();
    }

    public function render(QueueMonitorService $service)
    {
        $canManage = Auth::user()?->can('system.queue.manage') ?? false;
        $hasAnyFilter = trim((string) $this->textSearch) !== '' || $this->getActiveFilterCount() > 0;

        if (! $this->readyToLoad) {
            return view('livewire.system.queue-monitor', [
                'metrics' => [
                    'driver' => (string) config('queue.default', 'sync'),
                    'failed_driver' => (string) config('queue.failed.driver', 'database-uuids'),
                    'queues' => [],
                    'total_pending' => 0,
                    'has_high_backlog' => false,
                    'failed_count' => 0,
                    'failed_last_24h' => 0,
                    'affected_queues_count' => 0,
                ],
                'failedJobs' => null,
                'jobMetaMap' => [],
                'canManage' => $canManage,
                'hasAnyFilter' => $hasAnyFilter,
            ])
                ->layout('layouts.base')
                ->layoutData(['title' => 'Queue Monitor']);
        }

        $metrics = $service->getQueueMetrics();
        $this->syncFilterOptionLists($service, $metrics);

        $failedJobs = $this->search()->paginate($this->perPage);
        $this->totalData = $failedJobs->total();

        if ($failedJobs->isEmpty() && $failedJobs->currentPage() > 1) {
            $this->setPage(1);
            $failedJobs = $this->search()->paginate($this->perPage);
            $this->totalData = $failedJobs->total();
        }

        $jobMetaMap = [];
        foreach ($failedJobs as $job) {
            $jobMetaMap[(string) $job->id] = $service->extractJobMetadata(
                $job->payload_preview ?? null,
                $job->exception_preview ?? null
            );
        }

        return view('livewire.system.queue-monitor', [
            'metrics' => $metrics,
            'failedJobs' => $failedJobs,
            'jobMetaMap' => $jobMetaMap,
            'canManage' => $canManage,
            'hasAnyFilter' => $hasAnyFilter,
        ])
            ->layout('layouts.base')
            ->layoutData(['title' => 'Queue Monitor']);
    }
}
