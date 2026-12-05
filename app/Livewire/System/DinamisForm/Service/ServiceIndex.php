<?php

declare(strict_types=1);

namespace App\Livewire\System\DinamisForm\Service;

use App\Helpers\StatusHelper;
use App\Jobs\Tracked\BulkDeleteServiceCatalogJob;
use App\Models\ServiceCatalog;
use App\Platform\Iam\FeatureFlagService;
use App\Platform\UI\Traits\WithCustomPagination;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use App\Platform\UI\Traits\WithTableFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Livewire\Attributes\On;
use Livewire\Component;

class ServiceIndex extends Component
{
    use WithCustomPagination;
    use WithProgressiveDeferredLoad;
    use WithTableFilter;

    public string $layout = 'layouts.base';

    public string $title = 'Manajemen Katalog Layanan';

    // Explicit Filter Properties (PHP 8.5 compliance)
    public string $filter_status = '';

    public string $filter_type = '';

    /**
     * @var array<int, array{value: string, label: string}>
     */
    public array $statusOptions = [
        ['value' => '1', 'label' => 'Aktif'],
        ['value' => '0', 'label' => 'Tidak Aktif'],
    ];

    /**
     * @var array<int, array{value: string, label: string}>
     */
    public array $typeOptions = [];

    public function mount(): void
    {
        $this->authorizeView();
        $this->sortColumn = 'id';
        $this->sortDirection = 'desc';

        if ($this->readyToLoad) {
            $this->mountTableFilter();
        }
    }

    public function loadDataInit(): void
    {
        $this->readyToLoad = true;
        $this->mountTableFilter();
    }

    protected function authorizeView(): void
    {
        $user = auth()->user();
        if (! $user) {
            abort(403, 'Unauthorized.');
        }

        if (! app(FeatureFlagService::class)->isEnabled('module.service_catalog', $user)) {
            abort(403, 'Modul Katalog Layanan sedang dinonaktifkan.');
        }

        if (Gate::getPolicyFor(ServiceCatalog::class) !== null) {
            if (! Gate::forUser($user)->allows('viewAny', ServiceCatalog::class)) {
                abort(403, 'Anda tidak memiliki izin untuk melihat Katalog Layanan.');
            }

            return;
        }

        if (! $user->hasRole('SUPER-ADMIN') && ! $user->can('services.view') && ! $user->can('services.manage')) {
            abort(403, 'Anda tidak memiliki izin untuk melihat Katalog Layanan.');
        }
    }

    protected function authorizeManage(): void
    {
        $user = auth()->user();
        if (! $user) {
            abort(403, 'Unauthorized.');
        }

        if (! app(FeatureFlagService::class)->isEnabled('module.service_catalog', $user)) {
            abort(403, 'Modul Katalog Layanan sedang dinonaktifkan.');
        }

        if (Gate::getPolicyFor(ServiceCatalog::class) !== null) {
            if (! Gate::forUser($user)->allows('delete', ServiceCatalog::class)) {
                abort(403, 'Anda tidak memiliki izin untuk mengelola Katalog Layanan.');
            }

            return;
        }

        if (! $user->hasRole('SUPER-ADMIN') && ! $user->can('services.manage')) {
            abort(403, 'Anda tidak memiliki izin untuk mengelola Katalog Layanan.');
        }
    }

    protected function loadFilterOptions(): void
    {
        $types = ServiceCatalog::query()
            ->whereNotNull('type')
            ->distinct()
            ->orderBy('type')
            ->pluck('type')
            ->filter(static fn ($t): bool => is_string($t) && trim($t) !== '')
            ->values();

        $options = [];
        foreach ($types as $type) {
            $options[] = [
                'value' => $type,
                'label' => strtoupper(str_replace('_', ' ', $type)),
            ];
        }

        $this->typeOptions = $options;
    }

    protected function filterDefinitions(): array
    {
        return [
            'filter_status' => [
                'type' => 'exact',
                'column' => 'is_active',
                'cast' => 'bool',
            ],
            'filter_type' => [
                'type' => 'exact',
                'column' => 'type',
            ],
        ];
    }

    public function filterFields(): array
    {
        return [
            [
                'key' => 'filter_status',
                'label' => 'Status Aktif',
                'type' => 'select2',
                'options' => 'statusOptions',
                'optionValue' => 'value',
                'optionLabel' => 'label',
                'placeholder' => 'Semua Status',
                'col' => 'col-md-6',
            ],
            [
                'key' => 'filter_type',
                'label' => 'Tipe Layanan',
                'type' => 'select2',
                'options' => 'typeOptions',
                'optionValue' => 'value',
                'optionLabel' => 'label',
                'placeholder' => 'Semua Tipe',
                'col' => 'col-md-6',
            ],
        ];
    }

    public function search(): Builder
    {
        $query = ServiceCatalog::query()
            ->whereNull('parent_id')
            ->with([
                'form.statuses',
                'children.form.statuses',
                'children.children.form.statuses',
            ]);

        if (! empty($this->textSearch)) {
            $likeOp = DB::connection()->getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';
            $term = '%'.trim((string) $this->textSearch).'%';

            $query->where(function (Builder $q) use ($likeOp, $term): void {
                $q->where('name', $likeOp, $term)
                    ->orWhere('type', $likeOp, $term)
                    ->orWhereHas('children', function (Builder $childQuery) use ($likeOp, $term): void {
                        $childQuery->where('name', $likeOp, $term)
                            ->orWhere('type', $likeOp, $term);
                    });
            });
        }

        if ($this->filter_status !== '') {
            $query->where('is_active', $this->filter_status === '1');
        }

        if ($this->filter_type !== '') {
            $type = $this->filter_type;
            $query->where(function (Builder $q) use ($type): void {
                $q->where('type', $type)
                    ->orWhereHas('children', static fn (Builder $cq) => $cq->where('type', $type));
            });
        }

        $direction = strtolower((string) $this->order) === 'asc' ? 'asc' : 'desc';

        return $query->orderBy('id', $direction);
    }

    public function bulkButton(): void
    {
        $this->authorizeManage();

        if (! $this->hasBulkSelection()) {
            $this->dispatch('toastMagic', status: 'error', title: 'Gagal', message: 'Pilih minimal satu layanan.');

            return;
        }

        if ($this->bulkAction !== 'delete') {
            $this->dispatch('toastMagic', status: 'error', title: 'Gagal', message: 'Pilih aksi massal yang valid.');

            return;
        }

        $isAllMatching = (bool) $this->selectAllMatching;
        $excludedIds = array_values(array_unique(array_filter(
            array_map('intval', (array) $this->excludedIds),
            static fn (int $id): bool => $id > 0
        )));

        $ids = $isAllMatching
            ? []
            : array_values(array_unique(array_filter(
                array_map('intval', (array) $this->selected),
                static fn (int $id): bool => $id > 0
            )));

        $filterCriteria = [
            'textSearch' => trim((string) $this->textSearch),
            'filter_status' => (string) $this->filter_status,
            'filter_type' => (string) $this->filter_type,
            'excluded_ids' => $isAllMatching ? $excludedIds : [],
        ];

        $totalCount = $isAllMatching
            ? max(0, (int) $this->effectiveSelectedCount())
            : count($ids);

        if ($totalCount === 0) {
            $this->dispatch('toastMagic', status: 'warning', title: 'Info', message: 'Tidak ada layanan yang cocok untuk dihapus.');

            return;
        }

        $this->startJob(
            BulkDeleteServiceCatalogJob::class,
            [
                $ids,
                $isAllMatching,
                $filterCriteria,
                (int) (auth()->id() ?? 0),
            ],
            [
                'title' => 'Scheduler Task V.1.0: Hapus Massal Layanan',
                'message' => "Menghapus {$totalCount} layanan di latar belakang...",
                'total' => $totalCount,
                'tick_every' => 10,
                'actor_id' => auth()->id(),
                'excluded_ids' => $filterCriteria['excluded_ids'],
            ],
            'bulk'
        );

        $this->resetSelect();
        $this->dispatch('toastMagic', status: 'info', title: 'Tugas Dijadwalkan', message: "Penghapusan {$totalCount} layanan sedang diproses di latar belakang.");
    }

    #[On('refreshServices')]
    #[On('reloadTable')]
    #[On('scheduler-task-finished')]
    public function refreshServices(): void
    {
        $this->loadFilterOptions();
    }

    public function deleteService(int|string $id): void
    {
        $this->authorizeManage();

        $service = ServiceCatalog::find((int) $id);
        if ($service) {
            $this->deleteServiceHierarchy($service);
            $this->selected = array_values(array_diff(array_map('strval', (array) $this->selected), [(string) $id]));
            $this->dispatch('toastMagic', status: 'success', title: 'Berhasil', message: 'Layanan berhasil dihapus.');
        }
    }

    private function deleteServiceHierarchy(ServiceCatalog $service): void
    {
        $children = $service->children()->get();
        foreach ($children as $child) {
            $this->deleteServiceHierarchy($child);
        }

        $service->delete();
    }

    public function render()
    {
        $this->authorizeView();

        $services = null;
        $rootCount = 0;
        $totalSubServices = 0;
        $activeSubServices = 0;
        $linkedFormsCount = 0;

        if ($this->readyToLoad) {
            $services = $this->search()->paginate((int) ($this->perPage ?: 10));
            $this->totalData = $services->total();

            $rootCount = ServiceCatalog::query()->whereNull('parent_id')->count();
            $subAgg = ServiceCatalog::query()
                ->whereNotNull('parent_id')
                ->selectRaw('COUNT(*) as total_sub, SUM(CASE WHEN is_active = ? THEN 1 ELSE 0 END) as active_sub', [true])
                ->first();

            $totalSubServices = (int) ($subAgg->total_sub ?? 0);
            $activeSubServices = (int) ($subAgg->active_sub ?? 0);
            $linkedFormsCount = ServiceCatalog::query()->whereNotNull('form_id')->distinct('form_id')->count('form_id');
        }

        $allSteps = StatusHelper::getDefaultSteps();
        $sopSteps = array_values(array_filter($allSteps, static fn ($s): bool => ($s['category'] ?? '') !== 'cancel'));
        $cancelSteps = array_values(array_filter($allSteps, static fn ($s): bool => ($s['category'] ?? '') === 'cancel'));

        $user = auth()->user();
        $canManage = $user !== null && ($user->hasRole('SUPER-ADMIN') || $user->can('services.manage'));

        return view('livewire.system.dinamis-form.service.service-index', [
            'services' => $services,
            'totalServices' => $totalSubServices,
            'activeServices' => $activeSubServices,
            'totalCategories' => $rootCount,
            'linkedFormsCount' => $linkedFormsCount,
            'sopSteps' => $sopSteps,
            'cancelSteps' => $cancelSteps,
            'canManage' => $canManage,
            'hasStandaloneFormsRoute' => Route::has('admin.forms.index'),
        ])->layout($this->layout)->title($this->title);
    }
}
