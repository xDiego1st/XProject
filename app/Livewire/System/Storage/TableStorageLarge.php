<?php

namespace App\Livewire\System\Storage;

use App\Policies\StoragePolicy;
use App\Services\System\StorageService;
use App\Traits\WithCustomPagination;
use App\Traits\WithTableFilter;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithoutUrlPagination;

class TableStorageLarge extends Component
{
    use WithCustomPagination, WithoutUrlPagination, WithTableFilter;

    public $filterSize = '';

    public $filterDateRange = '';

    public $sizeOptions = [
        ['value' => '0-1048576', 'label' => '< 1 MB'],
        ['value' => '1048576-10485760', 'label' => '1 MB - 10 MB'],
        ['value' => '10485760-52428800', 'label' => '10 MB - 50 MB'],
        ['value' => '52428800-104857600', 'label' => '50 MB - 100 MB'],
        ['value' => '104857600', 'label' => '> 100 MB'],
    ];

    public function mount()
    {
        Gate::authorize('viewAny', StoragePolicy::class);
    }

    protected function filterDefinitions(): array
    {
        return [
            'textSearch' => [],
            'filterSize' => [],
            'filterDateRange' => [],
        ];
    }

    public function filterFields(): array
    {
        return [
            [
                'key' => 'textSearch',
                'label' => 'Cari Nama File',
                'type' => 'text',
                'placeholder' => 'Ketik nama file...',
                'col' => 'col-md-4 col-sm-12',
            ],
            [
                'key' => 'filterSize',
                'label' => 'Rentang Ukuran File',
                'type' => 'select2',
                'options' => 'sizeOptions',
                'placeholder' => 'Semua Ukuran',
                'col' => 'col-md-4 col-sm-12',
            ],
            [
                'key' => 'filterDateRange',
                'label' => 'Tanggal Modifikasi',
                'type' => 'date',
                'placeholder' => 'Pilih rentang tanggal...',
                'col' => 'col-md-4 col-sm-12',
            ],
        ];
    }

    public function search()
    {
        $service = app(StorageService::class);
        $items = $service->getLargeFiles();

        if (! empty($this->textSearch)) {
            $search = strtolower($this->textSearch);
            $items = array_filter($items, function ($item) use ($search) {
                return str_contains(strtolower($item['filename']), $search);
            });
        }

        if (! empty($this->filterSize)) {
            $parts = explode('-', $this->filterSize);
            if (count($parts) == 2) {
                $min = (int) $parts[0];
                $max = (int) $parts[1];
                $items = array_filter($items, function ($item) use ($min, $max) {
                    return $item['size'] >= $min && $item['size'] <= $max;
                });
            } else {
                $min = (int) $parts[0];
                $items = array_filter($items, function ($item) use ($min) {
                    return $item['size'] >= $min;
                });
            }
        }

        if (! empty($this->filterDateRange)) {
            $dates = explode(' to ', $this->filterDateRange);
            if (count($dates) == 2) {
                $start = strtotime($dates[0].' 00:00:00');
                $end = strtotime($dates[1].' 23:59:59');
                $items = array_filter($items, function ($item) use ($start, $end) {
                    $time = strtotime($item['date']);

                    return $time >= $start && $time <= $end;
                });
            } elseif (count($dates) == 1 && ! empty($dates[0])) {
                $start = strtotime($dates[0].' 00:00:00');
                $end = strtotime($dates[0].' 23:59:59');
                $items = array_filter($items, function ($item) use ($start, $end) {
                    $time = strtotime($item['date']);

                    return $time >= $start && $time <= $end;
                });
            }
        }

        if (! empty($this->sortColumn)) {
            $sortColumn = $this->sortColumn;
            $sortDirection = strtolower($this->sortDirection) === 'asc' ? 1 : -1;

            usort($items, function ($a, $b) use ($sortColumn, $sortDirection) {
                $valA = $a[$sortColumn] ?? null;
                $valB = $b[$sortColumn] ?? null;
                if ($valA == $valB) {
                    return 0;
                }

                return ($valA < $valB) ? -1 * $sortDirection : 1 * $sortDirection;
            });
        }

        return new class(array_values($items))
        {
            private $items;

            public function __construct($items)
            {
                $this->items = $items;
            }

            public function paginate($perPage, $columns = ['*'], $pageName = 'page', $page = null)
            {
                $page = $page ?: Paginator::resolveCurrentPage($pageName);
                $items = collect($this->items);

                return new LengthAwarePaginator(
                    $items->forPage($page, $perPage),
                    $items->count(),
                    $perPage,
                    $page,
                    ['path' => Paginator::resolveCurrentPath(), 'pageName' => $pageName]
                );
            }

            public function pluck($col)
            {
                return collect();
            }

            public function count()
            {
                return count($this->items);
            }
        };
    }

    #[On('deleteStorageFile-large')]
    public function deleteFile($hash, $category)
    {
        if (! auth()->user()?->hasRole('SUPER-ADMIN')) {
            abort(403, 'Akses ditolak. Hanya SUPER-ADMIN yang dapat menghapus berkas penyimpanan sistem.');
        }

        if ($hash && $category === 'large') {
            $this->alertEvent(
                'warning',
                'Hapus File',
                'Apakah Anda yakin ingin menghapus file ini?',
                'confirmDeleteFile-large',
                ['hash' => $hash, 'category' => $category]
            );
        }
    }

    #[On('confirmDeleteFile-large')]
    public function confirmDeleteFile($data)
    {
        if (! auth()->user()?->hasRole('SUPER-ADMIN')) {
            abort(403, 'Akses ditolak. Hanya SUPER-ADMIN yang dapat menghapus berkas penyimpanan sistem.');
        }

        $hash = $data['hash'] ?? null;
        $category = $data['category'] ?? null;
        $result = app(StorageService::class)->deleteFileByHash($hash, $category);
        if ($result) {
            $this->alertMessage('success', 'Berhasil', 'File berhasil dihapus.', 2000);
        } else {
            $this->alertMessage('error', 'Gagal', 'File gagal dihapus atau tidak ditemukan.', 2000);
        }
    }

    public function render()
    {
        Gate::authorize('viewAny', StoragePolicy::class);

        $data = $this->search()->paginate($this->perPage, ['*'], 'largePage', $this->getPage('largePage'));
        $this->totalData = $data->total();

        return view('livewire.system.storage.table-storage-large', [
            'data' => $data,
        ]);
    }
}
