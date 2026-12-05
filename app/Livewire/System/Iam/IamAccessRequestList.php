<?php

namespace App\Livewire\System\Iam;

use App\Models\Iam\IamAccessRequest;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use App\Traits\WithCustomPagination;
use App\Traits\WithTableFilter;
use Livewire\Component;

class IamAccessRequestList extends Component
{
    use WithCustomPagination, WithProgressiveDeferredLoad, WithTableFilter;

    public string $search = '';

    public string $filter_status = '';

    public string $filter_priority = '';

    public function mount()
    {
        $actor = auth()->user();
        if (! $actor || (! $actor->hasRole('SUPER-ADMIN') && ! $actor->can('iam.view') && ! $actor->can('iam.manage'))) {
            abort(403, 'Unauthorized.');
        }

        $this->bulkModel = IamAccessRequest::class;
        $this->mountWithProgressiveDeferredLoad();
    }

    public function authorizeBulkAction(string $action, mixed $target): bool
    {
        $actor = auth()->user();

        return (bool) ($actor && ($actor->hasRole('SUPER-ADMIN') || $actor->can('iam.manage')));
    }

    protected function filterDefinitions(): array
    {
        return [
            'filter_status' => [
                'type' => 'column',
                'field' => 'status',
            ],
            'filter_priority' => [
                'type' => 'column',
                'field' => 'priority',
            ],
        ];
    }

    public function filterFields(): array
    {
        return [
            [
                'key' => 'filter_status',
                'label' => 'Status Pengajuan',
                'type' => 'select',
                'options' => 'statusOptions',
                'placeholder' => 'Semua Status',
                'col' => 'col-md-6',
            ],
            [
                'key' => 'filter_priority',
                'label' => 'Prioritas',
                'type' => 'select',
                'options' => 'priorityOptions',
                'placeholder' => 'Semua Prioritas',
                'col' => 'col-md-6',
            ],
        ];
    }

    public function getStatusOptionsProperty(): array
    {
        return [
            'submitted' => 'Submitted (Menunggu)',
            'under_review' => 'Under Review (Ditinjau)',
            'approved' => 'Approved (Disetujui)',
            'rejected' => 'Rejected (Ditolak)',
            'revoked' => 'Revoked (Dicabut)',
        ];
    }

    public function getPriorityOptionsProperty(): array
    {
        return [
            'low' => 'Rendah',
            'medium' => 'Sedang',
            'high' => 'Tinggi',
            'urgent' => 'Mendesak',
        ];
    }

    public function search()
    {
        $query = IamAccessRequest::with(['requester', 'reviewer']);

        if ($this->search) {
            $likeOp = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $query->where(function ($outer) use ($likeOp): void {
                $outer->whereHas('requester', function ($q) use ($likeOp) {
                    $q->where('name', $likeOp, "%{$this->search}%")
                        ->orWhere('email', $likeOp, "%{$this->search}%");
                })
                    ->orWhere('request_type', $likeOp, "%{$this->search}%")
                    ->orWhere('target_name', $likeOp, "%{$this->search}%")
                    ->orWhere('business_justification', $likeOp, "%{$this->search}%");
            });
        }

        $query = $this->applyFilters($query);

        $allowedSort = ['id', 'request_type', 'status', 'priority', 'created_at', 'reviewed_at'];
        $sortDir = strtolower((string) $this->sortDirection) === 'asc' ? 'asc' : 'desc';
        if ($this->sortColumn && in_array($this->sortColumn, $allowedSort, true)) {
            $query->orderBy($this->sortColumn, $sortDir);
        } else {
            $query->orderByRaw("CASE WHEN status IN ('submitted', 'under_review', 'pending') THEN 0 ELSE 1 END")
                ->orderBy('created_at', 'desc');
        }

        return $query;
    }

    public function render()
    {
        return view('livewire.system.iam.iam-access-request-list', [
            'data' => $this->readyToLoad ? $this->search()->paginate($this->perPage) : null,
        ])->layout('layouts.base')->layoutData(['title' => 'IAM Center — Access Requests']);
    }
}
