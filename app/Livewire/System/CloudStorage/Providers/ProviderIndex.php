<?php

declare(strict_types=1);

namespace App\Livewire\System\CloudStorage\Providers;

use App\Models\CloudStorageConnection;
use App\Platform\Storage\CloudStorageManager;
use App\Policies\StoragePolicy;
use App\Traits\WithCustomPagination;
use App\Traits\WithProgressiveDeferredLoad;
use App\Traits\WithSweetAlert;
use App\Traits\WithTableFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\On;
use Livewire\Component;
use Throwable;

class ProviderIndex extends Component
{
    use WithCustomPagination;
    use WithProgressiveDeferredLoad;
    use WithSweetAlert;
    use WithTableFilter;

    public string $filter_name = '';

    public string $filter_driver = '';

    public string $filter_status = '';

    /** @var array<int, array<string, string>> */
    public array $driverOptions = [
        ['value' => 'local', 'label' => 'Local Storage'],
        ['value' => 's3', 'label' => 'S3-Compatible'],
        ['value' => 'gdrive', 'label' => 'Google Drive'],
    ];

    /** @var array<int, array<string, string>> */
    public array $statusOptions = [
        ['value' => 'healthy', 'label' => 'Healthy'],
        ['value' => 'unhealthy', 'label' => 'Unhealthy'],
        ['value' => 'unknown', 'label' => 'Unknown'],
    ];

    protected function filterDefinitions(): array
    {
        return [
            'filter_name' => ['field' => 'name', 'operator' => 'like'],
            'filter_driver' => ['field' => 'driver', 'operator' => '='],
            'filter_status' => ['field' => 'health_status', 'operator' => '='],
        ];
    }

    public function filterFields(): array
    {
        return [
            [
                'key' => 'filter_name',
                'label' => 'Connection Name',
                'type' => 'text',
                'placeholder' => 'Cari nama koneksi...',
                'col' => 'col-md-4',
            ],
            [
                'key' => 'filter_driver',
                'label' => 'Driver',
                'type' => 'select2',
                'options' => 'driverOptions',
                'placeholder' => 'Semua Driver',
                'col' => 'col-md-4',
            ],
            [
                'key' => 'filter_status',
                'label' => 'Health Status',
                'type' => 'select2',
                'options' => 'statusOptions',
                'placeholder' => 'Semua Status',
                'col' => 'col-md-4',
            ],
        ];
    }

    protected function filterableProperties(): array
    {
        return [
            'filter_name',
            'filter_driver',
            'filter_status',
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
        $this->bulkModel = CloudStorageConnection::class;
        $this->mountWithProgressiveDeferredLoad();
    }

    public function render()
    {
        Gate::authorize('viewAny', StoragePolicy::class);

        if (! $this->readyToLoad || ! Schema::hasTable('cloud_storage_connections')) {
            return view('livewire.system.cloud-storage.providers.provider-index', [
                'data' => new LengthAwarePaginator([], 0, $this->perPage ?: 10),
            ])->layout('layouts.base')->layoutData(['title' => 'Cloud Storage Connections']);
        }

        return view('livewire.system.cloud-storage.providers.provider-index', [
            'data' => $this->search()->paginate($this->perPage, ['*'], 'page'),
        ])->layout('layouts.base')->layoutData(['title' => 'Cloud Storage Connections']);
    }

    public function search(): Builder
    {
        $query = CloudStorageConnection::query();

        $this->applyFilters($query);

        if (! empty($this->textSearch)) {
            $likeOp = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $query->where(function (Builder $q) use ($likeOp): void {
                $q->where('name', $likeOp, "%{$this->textSearch}%")
                    ->orWhere('driver', $likeOp, "%{$this->textSearch}%")
                    ->orWhere('root_folder', $likeOp, "%{$this->textSearch}%");
            });
        }

        $allowedSort = ['id', 'name', 'driver', 'is_default', 'is_active', 'health_status', 'created_at'];
        $sortCol = in_array($this->sortColumn, $allowedSort, true) ? $this->sortColumn : 'created_at';
        $sortDir = strtolower((string) $this->sortDirection) === 'asc' ? 'asc' : 'desc';

        return $query->orderBy($sortCol, $sortDir);
    }

    public function addProvider(): void
    {
        Gate::authorize('manage', StoragePolicy::class);
        $this->redirect(route('admin.system.storage.providers.create'));
    }

    public function checkHealth(int $connectionId): void
    {
        Gate::authorize('manage', StoragePolicy::class);

        try {
            $connection = CloudStorageConnection::findOrFail($connectionId);
            $result = app(CloudStorageManager::class)->checkHealth($connection);

            if ($result['healthy']) {
                $this->alertMessage('success', 'Koneksi Sehat', $result['message'] ?? 'Koneksi aktif dan responsif.');
            } else {
                $this->alertMessageError($result['message'] ?? 'Koneksi gagal diverifikasi.');
            }
        } catch (Throwable $e) {
            $this->alertMessageError('Gagal memeriksa koneksi: '.$e->getMessage());
        }
    }

    public function openModalAsk(string $action, string $id): void
    {
        Gate::authorize('manage', StoragePolicy::class);

        try {
            $decryptId = decrypt($id);
            $connection = CloudStorageConnection::findOrFail($decryptId);
            $this->alertEvent(
                'warning',
                "Yakin ingin melakukan {$action} pada koneksi {$connection->name}?",
                'Pastikan tindakan ini sudah benar.',
                'askAction',
                ['action' => $action, 'id' => $id]
            );
        } catch (Throwable) {
            $this->alertMessageError('Payload tidak valid.');
        }
    }

    #[On('askAction')]
    public function askAction(array $data): void
    {
        Gate::authorize('manage', StoragePolicy::class);

        try {
            $decryptId = decrypt($data['id']);
            $connection = CloudStorageConnection::findOrFail($decryptId);

            if ($data['action'] === 'Delete') {
                $connection->delete();
                $this->alertMessage('success', 'Berhasil', 'Koneksi berhasil dihapus.');
            } elseif ($data['action'] === 'Set Default') {
                CloudStorageConnection::query()->update(['is_default' => false]);
                $connection->update(['is_default' => true, 'is_active' => true]);
                $this->alertMessage('success', 'Berhasil', 'Koneksi diset sebagai Default.');
            } elseif ($data['action'] === 'Toggle Active') {
                $connection->update(['is_active' => ! $connection->is_active]);
                $this->alertMessage('success', 'Berhasil', 'Status aktif koneksi diperbarui.');
            }
        } catch (Throwable) {
            $this->alertMessageError('Aksi gagal.');
        }
    }

    public function authorizeBulkAction(string $action, mixed $target): bool
    {
        return Gate::allows('manage', StoragePolicy::class);
    }
}
