<?php

declare(strict_types=1);

namespace App\Platform\UI\Traits;

use App\Traits\WithSweetAlert;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

trait WithCustomPagination
{
    use WithBulkAction;
    use WithPagination;
    use WithSweetAlert;

    public $totalAllData;

    public $textSearch;

    public $perPage = 10;

    public $show = [10, 25, 50, 100, 250];

    public $order = 'desc';

    public $sortColumn = 'id';

    public $sortDirection = 'desc';

    public $selectedID;

    public $totalData;

    #[Url]
    public $start_time;

    public $withTrash = false;

    public $fields = [];

    public $fieldLabels = [];

    /**
     * Request-scoped guard so Livewire 4 dual hooks (updatedPaginators + updatedPage)
     * do not query the same page IDs twice in a single request.
     */
    private ?string $lastSyncedPageSignature = null;

    public function updatedPerPage(mixed $value = null): void
    {
        $wasSelectAllMatching = (bool) $this->selectAllMatching;
        $preservedExcluded = $this->excludedIds;

        $this->resetPage();
        if (property_exists($this, 'paginators') && is_array($this->paginators)) {
            foreach (array_keys($this->paginators) as $pageName) {
                $this->resetPage((string) $pageName);
            }
        }

        if ($wasSelectAllMatching) {
            $this->selectAllMatching = true;
            $this->excludedIds = $preservedExcluded;
            $this->lastSyncedPageSignature = null;
            $this->syncSelectionForCurrentPage();
        } else {
            $this->resetSelect();
        }
    }

    public function jumpToPage(int $page, string $pageName = 'page'): void
    {
        if ($page >= 1) {
            $this->gotoPage($page, $pageName);
        }
    }

    public function updatedTextSearch(): void
    {
        $this->resetSelect();
        $this->setPage(1);
    }

    public function updatedOrder(): void
    {
        if ($this->selectAllMatching) {
            $this->lastSyncedPageSignature = null;
            $this->syncSelectionForCurrentPage();
        } else {
            $this->resetSelect();
        }
    }

    public function sortBy(string $column): void
    {
        if (! preg_match('/^[a-zA-Z_][a-zA-Z0-9_.]*$/', $column)) {
            return;
        }

        if (method_exists($this, 'sortableColumns')) {
            $allowed = $this->sortableColumns();
            if ($allowed !== [] && ! in_array($column, $allowed, true)) {
                return;
            }
        }

        if ($this->sortColumn === $column) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortColumn = $column;
            $this->sortDirection = 'asc';
        }

        $wasSelectAllMatching = (bool) $this->selectAllMatching;
        $preservedExcluded = $this->excludedIds;

        $this->resetPage();

        if ($wasSelectAllMatching) {
            $this->selectAllMatching = true;
            $this->excludedIds = $preservedExcluded;
            $this->lastSyncedPageSignature = null;
            $this->syncSelectionForCurrentPage();
        } else {
            $this->resetSelect();
        }
    }

    public function resetSort(string $defaultColumn = 'id', string $defaultDirection = 'desc'): void
    {
        $this->sortColumn = $defaultColumn;
        $this->sortDirection = $defaultDirection;

        $wasSelectAllMatching = (bool) $this->selectAllMatching;
        $preservedExcluded = $this->excludedIds;

        $this->resetPage();

        if ($wasSelectAllMatching) {
            $this->selectAllMatching = true;
            $this->excludedIds = $preservedExcluded;
            $this->lastSyncedPageSignature = null;
            $this->syncSelectionForCurrentPage();
        } else {
            $this->resetSelect();
        }
    }

    public function applySorting(mixed $query): mixed
    {
        if (is_string($this->sortColumn) && $this->sortColumn !== '' && preg_match('/^[a-zA-Z_][a-zA-Z0-9_.]*$/', $this->sortColumn)) {
            $allowed = method_exists($this, 'sortableColumns') ? $this->sortableColumns() : [];
            if ($allowed === [] || in_array($this->sortColumn, $allowed, true)) {
                $direction = strtolower((string) $this->sortDirection) === 'asc' ? 'asc' : 'desc';
                $query->orderBy($this->sortColumn, $direction);
            }
        }

        return $query;
    }

    /**
     * Active paginator name used by the component (override when using custom pageName).
     */
    protected function selectionPageName(): string
    {
        return 'page';
    }

    /**
     * Resolve IDs (string) on the currently active page (at most $this->perPage rows).
     *
     * @return array<int, string>
     */
    protected function resolveCurrentPageIds(?string $pageName = null): array
    {
        if (! method_exists($this, 'search')) {
            return [];
        }

        $searchQuery = $this->search();
        if ($searchQuery instanceof Relation) {
            $searchQuery = $searchQuery->getQuery();
        }

        $resolvedPageName = $pageName ?: $this->selectionPageName();
        $currentPage = max(1, (int) $this->getPage($resolvedPageName));
        $perPage = max(1, (int) ($this->perPage ?: 10));

        if ($searchQuery instanceof EloquentBuilder) {
            $model = $searchQuery->getModel();
            $keyName = $model->getKeyName();
            $qualifiedKey = $model->qualifyColumn($keyName);
            $base = $searchQuery->getQuery();

            $cloned = (clone $searchQuery)->withoutEagerLoads()->forPage($currentPage, $perPage);
            $ids = (! $base->distinct && empty($base->columns) && empty($base->groups))
                ? $cloned->pluck($qualifiedKey)
                : $cloned->get()->pluck($keyName);

            return $ids->map(static fn ($id): string => (string) $id)->values()->all();
        }

        if ($searchQuery instanceof QueryBuilder) {
            $cloned = (clone $searchQuery)->forPage($currentPage, $perPage);
            $ids = (! $searchQuery->distinct && empty($searchQuery->columns) && empty($searchQuery->groups))
                ? $cloned->pluck('id')
                : $cloned->get()->pluck('id');

            return $ids->map(static fn ($id): string => (string) $id)->values()->all();
        }

        return [];
    }

    /**
     * Synchronize checkbox state for the active page (preserving $selectAllMatching & $excludedIds across page changes).
     */
    public function syncSelectionForCurrentPage(?string $pageName = null): void
    {
        $resolvedPageName = $pageName ?: $this->selectionPageName();
        $currentPageIds = $this->resolveCurrentPageIds($resolvedPageName);

        if ($this->selectAllMatching) {
            $excluded = array_map('strval', (array) $this->excludedIds);
            $checkedOnPage = array_values(array_diff($currentPageIds, $excluded));

            $this->selected = $checkedOnPage;
            $this->selectAll = count($currentPageIds) > 0 && count($checkedOnPage) === count($currentPageIds);

            return;
        }

        $currentSelected = array_values(array_unique(array_map('strval', (array) $this->selected)));
        $this->selected = $currentSelected;

        if (count($currentPageIds) > 0) {
            $intersect = array_intersect($currentPageIds, $currentSelected);
            $this->selectAll = count($intersect) === count($currentPageIds);
        } else {
            $this->selectAll = false;
        }
    }

    public function updatedSelectAll(mixed $value): void
    {
        $currentPageIds = $this->resolveCurrentPageIds();
        $currentSelected = array_values(array_unique(array_map('strval', (array) $this->selected)));

        if ($value) {
            if ($this->selectAllMatching) {
                $this->excludedIds = array_values(array_diff(
                    array_map('strval', (array) $this->excludedIds),
                    $currentPageIds
                ));
                $this->selected = $currentPageIds;
            } else {
                $this->selected = array_values(array_unique(array_merge($currentSelected, $currentPageIds)));
            }
            $this->selectAll = count($currentPageIds) > 0;
        } else {
            if ($this->selectAllMatching) {
                $this->selected = [];
                $this->excludedIds = [];
                $this->selectAll = false;
                $this->selectAllMatching = false;
            } else {
                $this->selected = array_values(array_diff($currentSelected, $currentPageIds));
                $this->selectAll = false;
            }
        }
    }

    public function updatedSelected(): void
    {
        $currentPageIds = $this->resolveCurrentPageIds();
        $currentSelected = array_values(array_unique(array_map('strval', (array) $this->selected)));
        $this->selected = $currentSelected;

        if ($this->selectAllMatching) {
            $missingOnPage = array_values(array_diff($currentPageIds, $currentSelected));
            $excluded = array_map('strval', (array) $this->excludedIds);
            $excluded = array_values(array_unique(array_merge(
                array_diff($excluded, $currentSelected),
                $missingOnPage
            )));

            $this->excludedIds = $excluded;
            $this->selectAll = count($currentPageIds) > 0 && count($missingOnPage) === 0;

            if ($this->totalData !== null && (int) $this->totalData > 0 && count($this->excludedIds) >= (int) $this->totalData) {
                $this->selectAllMatching = false;
                $this->excludedIds = [];
                $this->selected = [];
                $this->selectAll = false;
            }

            return;
        }

        if (count($currentPageIds) > 0) {
            $intersect = array_intersect($currentPageIds, $currentSelected);
            $this->selectAll = count($intersect) === count($currentPageIds);
        } else {
            $this->selectAll = false;
        }
    }

    public function resetSelect(): void
    {
        $this->selectAll = false;
        $this->selectAllMatching = false;
        $this->selected = [];
        $this->excludedIds = [];
        $this->bulkAction = '';
        $this->lastSyncedPageSignature = null;
        $this->dispatch('resetSelect');
        $this->dispatch('reset-select2');
    }

    public function updatedPaginators(mixed $page, mixed $pageName): void
    {
        $resolvedPageName = is_string($pageName) && $pageName !== '' ? $pageName : $this->selectionPageName();
        $signature = $resolvedPageName.':'.(string) $page.':'.($this->selectAllMatching ? '1' : '0');

        if ($this->lastSyncedPageSignature === $signature) {
            return;
        }

        $this->lastSyncedPageSignature = $signature;
        $this->syncSelectionForCurrentPage($resolvedPageName);
    }

    public function updatedPage(mixed $page): void
    {
        $resolvedPageName = $this->selectionPageName();
        $signature = $resolvedPageName.':'.(string) $page.':'.($this->selectAllMatching ? '1' : '0');

        if ($this->lastSyncedPageSignature === $signature) {
            return;
        }

        $this->lastSyncedPageSignature = $signature;
        $this->syncSelectionForCurrentPage($resolvedPageName);
    }

    public function selectID(mixed $id): void
    {
        $this->selected[] = (string) $id;
    }

    private function applyTextSearchFilter(mixed $query): void
    {
        if (empty($this->textSearch)) {
            return;
        }

        $search = "%{$this->textSearch}%";
        $driver = DB::connection()->getDriverName();
        $likeOperator = $driver === 'pgsql' ? 'ILIKE' : 'LIKE';

        $query->where(function ($q) use ($search, $likeOperator, $driver) {
            foreach ($this->searchable['columns'] ?? [] as $column) {
                $q->orWhere($column, $likeOperator, $search);
            }

            foreach ($this->searchable['json_columns'] ?? [] as $jsonColumn) {
                if ($driver === 'pgsql') {
                    if (str_contains($jsonColumn, '->')) {
                        $q->orWhereRaw("{$jsonColumn} ILIKE ?", [$search]);
                    } else {
                        $q->orWhereRaw("{$jsonColumn}::text ILIKE ?", [$search]);
                    }
                } else {
                    $q->orWhereRaw("LOWER(CAST({$jsonColumn} AS CHAR)) LIKE LOWER(?)", [$search]);
                }
            }

            foreach ($this->searchable['relations'] ?? [] as $relation => $columns) {
                $q->orWhereHas($relation, function ($relationQuery) use ($columns, $search, $likeOperator) {
                    $relationQuery->where(function ($sub) use ($columns, $search, $likeOperator) {
                        foreach ($columns as $column) {
                            $sub->orWhere($column, $likeOperator, $search);
                        }
                    });
                });
            }

            foreach ($this->searchable['json_relations'] ?? [] as $relation => $jsonColumns) {
                $q->orWhereHas($relation, function ($relationQuery) use ($jsonColumns, $search, $driver) {
                    $relationQuery->where(function ($sub) use ($jsonColumns, $search, $driver) {
                        foreach ($jsonColumns as $jsonColumn) {
                            if ($driver === 'pgsql') {
                                if (str_contains($jsonColumn, '->')) {
                                    $sub->orWhereRaw("{$jsonColumn} ILIKE ?", [$search]);
                                } else {
                                    $sub->orWhereRaw("{$jsonColumn}::text ILIKE ?", [$search]);
                                }
                            } else {
                                $sub->orWhereRaw("LOWER(CAST({$jsonColumn} AS CHAR)) LIKE LOWER(?)", [$search]);
                            }
                        }
                    });
                });
            }
        });
    }

    #[On('refreshtable')]
    public function refreshtables(): void
    {
        $this->dispatch('$refresh');
    }

    public function toggleSwitchTrash(): void
    {
        $this->withTrash = ! $this->withTrash;

        // Reset selection BEFORE resetPage so old selection never syncs into trash/active transition
        $this->resetSelect();
        $this->resetPage();

        if (method_exists($this, 'alertMessage')) {
            $this->alertMessage(
                'info',
                'Mode Tampilan',
                $this->withTrash
                    ? 'Menampilkan Data yang dihapus.'
                    : 'Menampilkan Data Normal.',
                1800
            );
        }
        $this->dispatch('$refresh');
    }

    public function generateSearchPlaceholder(): string
    {
        $labels = [];

        foreach ($this->fields as $field) {
            if (isset($this->fieldLabels[$field])) {
                $labels[] = $this->fieldLabels[$field];
            }
        }

        return 'Ketik kata kunci untuk pencarian: '.implode(', ', $labels);
    }

    public function showImport(): void
    {
        $this->dispatch('show-import-ui');
    }
}
