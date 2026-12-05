<?php

declare(strict_types=1);

namespace App\Livewire\System\Database;

use App\Models\User;
use App\Platform\Iam\SudoModeService;
use App\Platform\System\Database\DatabaseMonitorService;
use App\Platform\UI\Traits\WithCustomPagination;
use App\Platform\UI\Traits\WithTableFilter;
use App\Traits\WithSweetAlert;
use Illuminate\Database\Query\Builder;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithoutUrlPagination;

class TableDatabaseStatistics extends Component
{
    use WithCustomPagination;
    use WithoutUrlPagination;
    use WithSweetAlert;
    use WithTableFilter;

    public string $filter_schema = '';

    public string $filter_needs_vacuum = '';

    public string $sudoPassword = '';

    public string $pendingVacuumSchema = '';

    public string $pendingVacuumTable = '';

    public bool $showSudoModal = false;

    /**
     * @var array<int, array<string, string>>
     */
    public array $schemaOptions = [];

    /**
     * @var array<int, array<string, string>>
     */
    public array $needsVacuumOptions = [];

    /**
     * @var array<int, string>
     */
    private const ALLOWED_SORT_COLUMNS = [
        'relname',
        'total_size',
        'total_size_bytes',
        'n_live_tup',
        'n_dead_tup',
        'last_vacuum',
    ];

    public function mount(DatabaseMonitorService $service): void
    {
        $this->authorize('system.database.view');

        $driver = $service->getDriverName();
        $this->sortColumn = $driver === 'pgsql' ? 'n_dead_tup' : 'relname';
        $this->sortDirection = $driver === 'pgsql' ? 'desc' : 'asc';

        $this->schemaOptions = [
            ['value' => '', 'label' => 'Semua Schema'],
            ['value' => 'public', 'label' => 'Public'],
            ['value' => 'pg_catalog', 'label' => 'System (pg_catalog)'],
        ];

        $this->needsVacuumOptions = [
            ['value' => '', 'label' => 'Semua'],
            ['value' => 'yes', 'label' => 'Yes (>100 dead tuples)'],
        ];
    }

    protected function selectionPageName(): string
    {
        return 'dbStatsPage';
    }

    protected function filterDefinitions(): array
    {
        return [
            'filter_schema' => [],
            'filter_needs_vacuum' => [],
        ];
    }

    public function filterFields(): array
    {
        return [
            [
                'key' => 'filter_schema',
                'label' => 'Schema',
                'type' => 'select2',
                'options' => 'schemaOptions',
                'col' => 'col-md-6',
            ],
            [
                'key' => 'filter_needs_vacuum',
                'label' => 'Needs Vacuum',
                'type' => 'select2',
                'options' => 'needsVacuumOptions',
                'col' => 'col-md-6',
            ],
        ];
    }

    public function search(): Builder
    {
        $service = app(DatabaseMonitorService::class);
        $query = $service->getTableStatsQuery();

        if (! empty($this->textSearch)) {
            $likeOp = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $query->where('relname', $likeOp, '%'.$this->textSearch.'%');
        }

        if (! empty($this->filter_schema)) {
            $query->where('schemaname', $this->filter_schema);
        }

        if (! empty($this->filter_needs_vacuum) && $this->filter_needs_vacuum === 'yes') {
            $query->where('n_dead_tup', '>', 100);
        }

        $safeSort = in_array($this->sortColumn, self::ALLOWED_SORT_COLUMNS, true) ? $this->sortColumn : 'relname';
        $safeDir = strtolower((string) $this->sortDirection) === 'asc' ? 'asc' : 'desc';

        if ($safeSort === 'total_size') {
            $query->orderBy('total_size_bytes', $safeDir);
        } else {
            $query->orderBy($safeSort, $safeDir);
        }

        return $query;
    }

    public function updatedSelected(): void
    {
        // Table statistics are read-only rows without selection checkboxes.
    }

    public function updatedTextSearch(): void
    {
        $this->resetPage('dbStatsPage');
    }

    public function triggerVacuum(string $schema, string $table): void
    {
        $this->authorize('system.database.manage');

        $sudo = app(SudoModeService::class);
        if (! $sudo->isActive()) {
            $this->pendingVacuumSchema = $schema;
            $this->pendingVacuumTable = $table;
            $this->sudoPassword = '';
            $this->showSudoModal = true;

            return;
        }

        $this->executeVacuum(['schema' => $schema, 'table' => $table]);
    }

    public function confirmSudoAndVacuum(): void
    {
        $this->authorize('system.database.manage');

        $user = auth()->user();
        $sudo = app(SudoModeService::class);

        if (! $user instanceof User || ! $sudo->confirmWithPassword($user, $this->sudoPassword)) {
            $this->addError('sudoPassword', 'Kata sandi konfirmasi (Sudo Mode) tidak valid.');

            return;
        }

        $this->sudoPassword = '';
        $this->showSudoModal = false;

        $this->executeVacuum([
            'schema' => $this->pendingVacuumSchema ?: 'public',
            'table' => $this->pendingVacuumTable,
        ]);
    }

    #[On('executeVacuum')]
    public function executeVacuum(array $data = []): void
    {
        $this->authorize('system.database.manage');
        app(SudoModeService::class)->requireActive('Konfirmasi password (sudo mode 10 menit) diperlukan untuk menjalankan VACUUM.');

        $schema = (string) ($data['schema'] ?? 'public');
        $table = (string) ($data['table'] ?? '');

        if ($table === '') {
            return;
        }

        $service = app(DatabaseMonitorService::class);
        $success = $service->triggerVacuum($schema, $table);

        if ($success) {
            $this->alertMessage('success', 'Berhasil', "Tabel {$table} berhasil di-vacuum.");
        } else {
            $this->alertMessage('error', 'Gagal', "Gagal menjalankan VACUUM pada tabel {$table}.");
        }
    }

    public function render(DatabaseMonitorService $service)
    {
        $this->authorize('system.database.view');

        $driver = $service->getDriverName();
        $tables = $this->search()->paginate($this->perPage, ['*'], 'dbStatsPage');

        return view('livewire.system.database.table-database-statistics', [
            'tables' => $tables,
            'driver' => $driver,
        ]);
    }
}
