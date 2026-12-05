<?php

declare(strict_types=1);

namespace App\Livewire\Platform\Audit;

use App\Jobs\Tracked\ExportAuditLogsJob;
use App\Platform\Audit\AuditIntegrityVerifier;
use App\Platform\Audit\SystemAuditLog;
use App\Platform\UI\Traits\WithCustomPagination;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use App\Platform\UI\Traits\WithTableFilter;
use App\Policies\AuditTrailPolicy;
use App\Traits\WithJobProgress;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UnifiedAuditExplorer extends Component
{
    use WithCustomPagination;
    use WithJobProgress;
    use WithProgressiveDeferredLoad;
    use WithTableFilter;

    #[Url(as: 'stream')]
    public string $activeStream = 'ALL';

    public string $filter_actor = '';

    public string $filter_module = '';

    public string $filter_action = '';

    public string $filter_ip = '';

    public string $filter_correlation_id = '';

    public string $filter_severity = '';

    public string $filter_date_from = '';

    public string $filter_date_to = '';

    public bool $showDiffModal = false;

    #[Locked]
    public ?int $selectedLogId = null;

    /**
     * @var array<string, mixed>
     */
    public array $diffOld = [];

    /**
     * @var array<string, mixed>
     */
    public array $diffNew = [];

    /**
     * @var array<string, mixed>
     */
    public array $jsonChanges = [];

    /**
     * @var array<string, mixed>|null
     */
    public ?array $integritySummary = null;

    private ?bool $hasAuditTable = null;

    private ?SystemAuditLog $resolvedSelectedLog = null;

    protected $listeners = [
        'reloadTable' => '$refresh',
    ];

    public function mount(): void
    {
        $this->authorize('viewAny', AuditTrailPolicy::class);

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
        return array_merge(['ALL'], SystemAuditLog::STREAMS);
    }

    public function switchStream(string $stream): void
    {
        $this->authorize('viewAny', AuditTrailPolicy::class);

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
            'filter_actor' => [
                'type' => 'callback',
                'callback' => function (Builder $query, mixed $value): void {
                    $term = trim((string) $value);
                    if ($term === '') {
                        return;
                    }
                    $likeOp = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
                    $query->where(function (Builder $q) use ($term, $likeOp): void {
                        $q->where('actor_name', $likeOp, "%{$term}%")
                            ->orWhere('actor_role', $likeOp, "%{$term}%");
                    });
                },
            ],
            'filter_module' => [
                'field' => 'module',
                'operator' => 'like',
            ],
            'filter_action' => [
                'field' => 'action',
                'operator' => 'like',
            ],
            'filter_ip' => [
                'field' => 'ip_address',
                'operator' => 'like',
            ],
            'filter_correlation_id' => [
                'type' => 'callback',
                'callback' => function (Builder $query, mixed $value): void {
                    $corr = trim((string) $value);
                    if ($corr === '') {
                        return;
                    }
                    if ($query->getConnection()->getDriverName() === 'pgsql') {
                        $query->whereRaw('CAST(correlation_id AS TEXT) ILIKE ?', ["%{$corr}%"]);
                    } else {
                        $query->where('correlation_id', 'like', "%{$corr}%");
                    }
                },
            ],
            'filter_severity' => [
                'field' => 'severity',
                'operator' => 'exact',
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
                        // Ignore malformed date filter input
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
                        // Ignore malformed date filter input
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
                'key' => 'filter_actor',
                'label' => 'Aktor / Role',
                'type' => 'text',
                'placeholder' => 'Nama aktor atau role...',
                'col' => 'col-md-3 col-sm-6',
            ],
            [
                'key' => 'filter_module',
                'label' => 'Modul',
                'type' => 'text',
                'placeholder' => 'Contoh: iam, auth, user...',
                'col' => 'col-md-3 col-sm-6',
            ],
            [
                'key' => 'filter_action',
                'label' => 'Aksi / Event',
                'type' => 'text',
                'placeholder' => 'Contoh: created, login_success...',
                'col' => 'col-md-3 col-sm-6',
            ],
            [
                'key' => 'filter_severity',
                'label' => 'Severity',
                'type' => 'select2',
                'options' => 'severityOptions',
                'optionValue' => 'value',
                'optionLabel' => 'label',
                'placeholder' => 'Semua Severity',
                'col' => 'col-md-3 col-sm-6',
            ],
            [
                'key' => 'filter_ip',
                'label' => 'Alamat IP',
                'type' => 'text',
                'placeholder' => '127.0.0.1',
                'col' => 'col-md-3 col-sm-6',
            ],
            [
                'key' => 'filter_correlation_id',
                'label' => 'Correlation ID',
                'type' => 'text',
                'placeholder' => 'UUID Correlation ID...',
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

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public function severityOptions(): array
    {
        return [
            ['value' => 'info', 'label' => 'Info'],
            ['value' => 'notice', 'label' => 'Notice'],
            ['value' => 'warning', 'label' => 'Warning'],
            ['value' => 'error', 'label' => 'Error'],
            ['value' => 'critical', 'label' => 'Critical'],
        ];
    }

    public function search(): Builder
    {
        $query = SystemAuditLog::query()
            ->stream($this->activeStream);

        $search = trim((string) $this->textSearch);
        if ($search !== '') {
            $driver = $query->getConnection()->getDriverName();
            $likeOp = $driver === 'pgsql' ? 'ilike' : 'like';
            $query->where(function (Builder $q) use ($search, $likeOp, $driver): void {
                $q->where('actor_name', $likeOp, "%{$search}%")
                    ->orWhere('module', $likeOp, "%{$search}%")
                    ->orWhere('action', $likeOp, "%{$search}%")
                    ->orWhere('subject_type', $likeOp, "%{$search}%")
                    ->orWhere('subject_label', $likeOp, "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%");

                if ($driver === 'pgsql') {
                    $q->orWhereRaw('CAST(correlation_id AS TEXT) ILIKE ?', ["%{$search}%"]);
                } else {
                    $q->orWhere('correlation_id', 'like', "%{$search}%");
                }
            });
        }

        $query = $this->applyFilters($query);

        $direction = ($this->order === 'asc' || $this->sortDirection === 'asc') ? 'asc' : 'desc';

        return $query
            ->orderBy('occurred_at', $direction)
            ->orderBy('id', $direction);
    }

    public function viewDiff(int $logId): void
    {
        $this->authorize('viewAny', AuditTrailPolicy::class);

        $log = SystemAuditLog::query()->find($logId);
        if (! $log) {
            return;
        }

        $this->resolvedSelectedLog = $log;
        $this->selectedLogId = (int) $log->id;
        $this->diffOld = is_array($log->old_values) ? $log->old_values : [];
        $this->diffNew = is_array($log->new_values) ? $log->new_values : [];

        $this->jsonChanges = [];
        $allKeys = array_unique(array_merge(array_keys($this->diffOld), array_keys($this->diffNew)));
        foreach ($allKeys as $key) {
            $oldVal = $this->diffOld[$key] ?? null;
            $newVal = $this->diffNew[$key] ?? null;
            if ($oldVal !== $newVal) {
                $this->jsonChanges[(string) $key] = [
                    'old' => $oldVal,
                    'new' => $newVal,
                ];
            }
        }

        $this->showDiffModal = true;
    }

    public function closeDiffModal(): void
    {
        $this->showDiffModal = false;
        $this->selectedLogId = null;
        $this->diffOld = [];
        $this->diffNew = [];
        $this->jsonChanges = [];
    }

    public function verifyIntegrity(): void
    {
        $this->authorize('viewAny', AuditTrailPolicy::class);

        $result = app(AuditIntegrityVerifier::class)->verify();
        $this->integritySummary = $result;

        if ($result['valid']) {
            $this->alertMessage('success', 'Integritas Terverifikasi', "Semua {$result['count']} entri audit lintas {$result['partitions_checked']} partisi valid.");
        } else {
            $this->alertMessage(
                'error',
                'Integritas Terganggu!',
                "Manipulasi terdeteksi pada partisi {$result['corrupted_partition']} seq #{$result['corrupted_chain_seq']} ({$result['reason']})."
            );
        }
    }

    public function exportAsync(string $format = 'csv'): void
    {
        $this->authorize('export', AuditTrailPolicy::class);

        $normalized = strtolower($format) === 'json' ? 'json' : 'csv';
        $filters = [
            'stream' => $this->activeStream,
            'textSearch' => $this->textSearch,
            'filter_actor' => $this->filter_actor,
            'filter_module' => $this->filter_module,
            'filter_action' => $this->filter_action,
            'filter_severity' => $this->filter_severity,
            'filter_ip' => $this->filter_ip,
            'filter_correlation_id' => $this->filter_correlation_id,
            'filter_date_from' => $this->filter_date_from,
            'filter_date_to' => $this->filter_date_to,
        ];

        $this->startJob(
            ExportAuditLogsJob::class,
            [$filters, $normalized],
            [
                'title' => 'Ekspor Unified Audit Ledger ('.strtoupper($normalized).')',
                'message' => 'Memproses ekspor entri audit di latar belakang...',
                'tick_every' => 50,
            ],
            (string) config('platform.audit.queue', 'audit')
        );
    }

    public function exportCsv(): StreamedResponse
    {
        $this->authorize('export', AuditTrailPolicy::class);

        $filename = 'unified-audit-logs-'.now()->format('Ymd-His').'.csv';
        $query = (clone $this->search())->reorder()->orderBy('id');

        return response()->streamDownload(function () use ($query): void {
            $handle = fopen('php://output', 'wb');
            if ($handle === false) {
                return;
            }

            fputcsv($handle, [
                'ID',
                'Occurred At',
                'Correlation ID',
                'Stream',
                'Module',
                'Action',
                'Status',
                'Severity',
                'Actor ID',
                'Actor Name',
                'Actor Role',
                'Subject Type',
                'Subject ID',
                'Subject Label',
                'IP Address',
                'HTTP Method',
                'Request Path',
                'Partition Key',
                'Chain Seq',
            ], ',', '"', '\\');

            foreach ($query->cursor() as $row) {
                fputcsv($handle, [
                    $row->id,
                    $row->occurred_at?->toIso8601String() ?? '',
                    $this->sanitizeCsvCell((string) ($row->correlation_id ?? '')),
                    $this->sanitizeCsvCell((string) $row->stream),
                    $this->sanitizeCsvCell((string) $row->module),
                    $this->sanitizeCsvCell((string) $row->action),
                    $this->sanitizeCsvCell((string) $row->status),
                    $this->sanitizeCsvCell((string) $row->severity),
                    $row->actor_id ?? '',
                    $this->sanitizeCsvCell((string) ($row->actor_name ?? '')),
                    $this->sanitizeCsvCell((string) ($row->actor_role ?? '')),
                    $this->sanitizeCsvCell((string) ($row->subject_type ?? '')),
                    $this->sanitizeCsvCell((string) ($row->subject_id ?? '')),
                    $this->sanitizeCsvCell((string) ($row->subject_label ?? '')),
                    $this->sanitizeCsvCell((string) ($row->ip_address ?? '')),
                    $this->sanitizeCsvCell((string) ($row->http_method ?? '')),
                    $this->sanitizeCsvCell((string) ($row->request_path ?? '')),
                    $this->sanitizeCsvCell((string) ($row->partition_key ?? '')),
                    $row->chain_seq ?? '',
                ], ',', '"', '\\');
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportJson(): StreamedResponse
    {
        $this->authorize('export', AuditTrailPolicy::class);

        $filename = 'unified-audit-logs-'.now()->format('Ymd-His').'.jsonl';
        $query = (clone $this->search())->reorder()->orderBy('id');

        return response()->streamDownload(function () use ($query): void {
            $handle = fopen('php://output', 'wb');
            if ($handle === false) {
                return;
            }

            foreach ($query->cursor() as $row) {
                $encoded = json_encode($row->toArray(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                if ($encoded !== false) {
                    fwrite($handle, $encoded."\n");
                }
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'application/x-ndjson; charset=UTF-8',
        ]);
    }

    protected function sanitizeCsvCell(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }

    /**
     * @return array<string, mixed>
     */
    protected function computeMetricsAndStreamCounts(): array
    {
        $defaults = [
            'total' => 0,
            'today' => 0,
            'critical_or_warning' => 0,
            'chained' => 0,
            'stream_counts' => array_fill_keys($this->allowedStreams(), 0),
        ];

        if (! $this->readyToLoad || ! $this->auditTableExists()) {
            return $defaults;
        }

        $todayStart = now()->startOfDay()->format('Y-m-d H:i:s');
        $todayEnd = now()->endOfDay()->format('Y-m-d H:i:s');

        $rows = DB::table('system_audit_logs')
            ->select('stream')
            ->selectRaw('COUNT(*) as total_cnt')
            ->selectRaw('SUM(CASE WHEN occurred_at >= ? AND occurred_at <= ? THEN 1 ELSE 0 END) as today_cnt', [$todayStart, $todayEnd])
            ->selectRaw("SUM(CASE WHEN severity IN ('warning', 'error', 'critical') THEN 1 ELSE 0 END) as alert_cnt")
            ->selectRaw('SUM(CASE WHEN row_hmac IS NOT NULL THEN 1 ELSE 0 END) as chained_cnt')
            ->groupBy('stream')
            ->get();

        $streamCounts = array_fill_keys($this->allowedStreams(), 0);
        $total = 0;
        $today = 0;
        $alert = 0;
        $chained = 0;

        foreach ($rows as $row) {
            $cnt = (int) ($row->total_cnt ?? 0);
            $total += $cnt;
            $today += (int) ($row->today_cnt ?? 0);
            $alert += (int) ($row->alert_cnt ?? 0);
            $chained += (int) ($row->chained_cnt ?? 0);

            $key = strtoupper((string) ($row->stream ?? ''));
            if (array_key_exists($key, $streamCounts)) {
                $streamCounts[$key] = $cnt;
            }
        }

        $streamCounts['ALL'] = $total;

        return [
            'total' => $total,
            'today' => $today,
            'critical_or_warning' => $alert,
            'chained' => $chained,
            'stream_counts' => $streamCounts,
        ];
    }

    public function render()
    {
        if (! $this->readyToLoad || ! $this->auditTableExists()) {
            $metrics = [
                'total' => 0,
                'today' => 0,
                'critical_or_warning' => 0,
                'chained' => 0,
                'stream_counts' => array_fill_keys($this->allowedStreams(), 0),
            ];
            $perPage = max(1, (int) ($this->perPage ?: 10));
            $data = new LengthAwarePaginator([], 0, $perPage);
            $selectedLog = null;
        } else {
            $metrics = $this->computeMetricsAndStreamCounts();
            $perPage = max(1, (int) ($this->perPage ?: 10));
            $hasSearchOrFilter = trim((string) $this->textSearch) !== '' || $this->getActiveFilterCount() > 0;

            if ($hasSearchOrFilter) {
                $data = $this->search()->paginate($perPage);
            } else {
                $currentPage = max(1, (int) $this->getPage('page'));
                $streamTotal = (int) ($metrics['stream_counts'][$this->activeStream] ?? 0);
                $items = $streamTotal > 0
                    ? $this->search()->forPage($currentPage, $perPage)->get()
                    : collect();

                $data = new LengthAwarePaginator(
                    $items,
                    $streamTotal,
                    $perPage,
                    $currentPage,
                    [
                        'path' => Paginator::resolveCurrentPath(),
                        'pageName' => 'page',
                    ]
                );
            }

            $selectedLog = ($this->showDiffModal && $this->selectedLogId !== null)
                ? ($this->resolvedSelectedLog ?? SystemAuditLog::query()->find($this->selectedLogId))
                : null;
        }

        return view('livewire.platform.audit.unified-audit-explorer', [
            'data' => $data,
            'metrics' => $metrics,
            'selectedLog' => $selectedLog,
            'streams' => $this->allowedStreams(),
        ])
            ->layout('layouts.base')
            ->layoutData(['title' => 'Unified Audit Explorer — '.config('platform.name', 'ProjectStarter')]);
    }

    private function auditTableExists(): bool
    {
        if ($this->hasAuditTable === null) {
            $this->hasAuditTable = Schema::hasTable('system_audit_logs');
        }

        return $this->hasAuditTable;
    }
}
