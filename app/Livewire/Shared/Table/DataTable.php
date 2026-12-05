<?php

namespace App\Livewire\Shared\Table;

use App\Traits\WithCustomPagination;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

abstract class DataTable extends Component
{
    use WithCustomPagination;

    public string $search = '';

    /**
     * Define the underlying Eloquent Model class.
     */
    abstract public function model(): string;

    /**
     * Define the columns configuration.
     *
     * @return array<Column>
     */
    abstract public function columns(): array;

    /**
     * Base query builder for the table.
     */
    public function query(): Builder
    {
        $modelClass = $this->model();

        return $modelClass::query();
    }

    /**
     * Define bulk actions dictionary.
     *
     * @return array<string, array{label: string, icon?: string, variant?: string, permission?: string}>
     */
    public function bulkActions(): array
    {
        return [
            'delete' => [
                'label' => 'Pindahkan ke Sampah',
                'variant' => 'danger',
                'icon' => 'trash',
            ],
        ];
    }

    public function mount(): void
    {
        $this->bulkModel = $this->model();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
        $this->resetSelect();
    }

    public function search(): Builder
    {
        $query = $this->query();

        // Apply soft deletes if trash mode is active
        if ($this->withTrash && method_exists($query->getModel(), 'bootSoftDeletes')) {
            $query->onlyTrashed();
        }

        // Apply search on searchable columns
        if (! empty($this->search)) {
            $searchTerm = '%'.$this->search.'%';
            $columns = $this->columns();
            $likeOp = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';

            $query->where(function (Builder $q) use ($columns, $searchTerm, $likeOp) {
                foreach ($columns as $column) {
                    if ($column->isSearchable() && ! $column->isAction()) {
                        $key = $column->getKey();
                        if (str_contains($key, '.')) {
                            // Relational search
                            [$relation, $field] = explode('.', $key, 2);
                            $q->orWhereHas($relation, function ($rq) use ($field, $searchTerm, $likeOp) {
                                $rq->where($field, $likeOp, $searchTerm);
                            });
                        } else {
                            $q->orWhere($key, $likeOp, $searchTerm);
                        }
                    }
                }
            });
        }

        // Apply sort
        if ($this->sortColumn) {
            $query->orderBy($this->sortColumn, $this->sortDirection);
        }

        return $query;
    }

    public function render()
    {
        $columns = collect($this->columns())->filter(function (Column $column) {
            if ($permission = $column->getPermission()) {
                return Gate::allows($permission);
            }

            return true;
        })->values()->all();

        $rows = $this->search()->paginate($this->perPage);

        return view('livewire.shared.table.data-table', [
            'columns' => $columns,
            'rows' => $rows,
            'bulkActionsList' => $this->bulkActions(),
        ]);
    }
}
