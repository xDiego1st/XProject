<?php

declare(strict_types=1);

namespace App\Livewire\System\CloudStorage\Monitoring;

use App\Jobs\Tracked\UploadBackupToCloudJob;
use App\Models\CloudStorageUpload;
use App\Policies\StoragePolicy;
use App\Traits\WithCustomPagination;
use App\Traits\WithProgressiveDeferredLoad;
use App\Traits\WithSweetAlert;
use App\Traits\WithTableFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

class UploadQueueIndex extends Component
{
    use WithCustomPagination;
    use WithProgressiveDeferredLoad;
    use WithSweetAlert;
    use WithTableFilter;

    public string $filter_status = '';

    public string $filter_remote_path = '';

    /** @var array<int, array<string, string>> */
    public array $statusOptions = [
        ['value' => 'pending', 'label' => 'Pending'],
        ['value' => 'uploading', 'label' => 'Uploading'],
        ['value' => 'completed', 'label' => 'Completed'],
        ['value' => 'failed', 'label' => 'Failed'],
    ];

    protected function filterDefinitions(): array
    {
        return [
            'filter_status' => ['field' => 'status', 'operator' => '='],
            'filter_remote_path' => ['field' => 'remote_path', 'operator' => 'like'],
        ];
    }

    public function filterFields(): array
    {
        return [
            [
                'key' => 'filter_remote_path',
                'label' => 'Remote Path / File Name',
                'type' => 'text',
                'placeholder' => 'Cari path file...',
                'col' => 'col-md-6',
            ],
            [
                'key' => 'filter_status',
                'label' => 'Status',
                'type' => 'select2',
                'options' => 'statusOptions',
                'placeholder' => 'Semua Status',
                'col' => 'col-md-6',
            ],
        ];
    }

    protected function filterableProperties(): array
    {
        return [
            'filter_status',
            'filter_remote_path',
            'textSearch',
        ];
    }

    public function updated(string $propertyName): void
    {
        $this->updatedWithTableFilter($propertyName);
    }

    public function mount(): void
    {
        Gate::authorize('viewAny', StoragePolicy::class);
        $this->bulkModel = CloudStorageUpload::class;
        $this->mountWithProgressiveDeferredLoad();
    }

    public function retryUpload(int $uploadId): void
    {
        Gate::authorize('manage', StoragePolicy::class);

        $upload = CloudStorageUpload::findOrFail($uploadId);
        $upload->update(['status' => 'pending', 'error_message' => null]);
        UploadBackupToCloudJob::dispatch(
            uploadId: $upload->id,
            backupId: (int) ($upload->subject_id ?? 0),
            connectionId: (int) ($upload->connection_id ?? 0),
        );

        $this->alertMessage('success', 'Dijadwalkan Ulang', 'Unggahan telah dimasukkan kembali ke antrean.');
    }

    public function render()
    {
        Gate::authorize('viewAny', StoragePolicy::class);

        if (! $this->readyToLoad || ! Schema::hasTable('cloud_storage_uploads')) {
            return view('livewire.system.cloud-storage.monitoring.upload-queue-index', [
                'data' => new LengthAwarePaginator([], 0, $this->perPage ?: 10),
                'hasActiveUploads' => false,
            ])->layout('layouts.base')->layoutData(['title' => 'Upload Queue Monitor']);
        }

        $query = $this->search();
        $hasActiveUploads = (clone $query)->where('status', 'uploading')->exists();

        return view('livewire.system.cloud-storage.monitoring.upload-queue-index', [
            'data' => $query->paginate($this->perPage, ['*'], 'page'),
            'hasActiveUploads' => $hasActiveUploads,
        ])->layout('layouts.base')->layoutData(['title' => 'Upload Queue Monitor']);
    }

    public function search(): Builder
    {
        $query = CloudStorageUpload::query()->with('connection');

        $this->applyFilters($query);

        if (! empty($this->textSearch)) {
            $likeOp = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $query->where(function (Builder $q) use ($likeOp): void {
                $q->where('remote_path', $likeOp, "%{$this->textSearch}%")
                    ->orWhere('local_path', $likeOp, "%{$this->textSearch}%");
            });
        }

        $allowedSort = ['id', 'remote_path', 'size_bytes', 'status', 'completed_at', 'created_at'];
        $sortCol = in_array($this->sortColumn, $allowedSort, true) ? $this->sortColumn : 'created_at';
        $sortDir = strtolower((string) $this->sortDirection) === 'asc' ? 'asc' : 'desc';

        return $query->orderBy($sortCol, $sortDir);
    }

    public function authorizeBulkAction(string $action, mixed $target): bool
    {
        return Gate::allows('manage', StoragePolicy::class);
    }
}
