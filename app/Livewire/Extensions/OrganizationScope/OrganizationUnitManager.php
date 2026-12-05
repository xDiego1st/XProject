<?php

declare(strict_types=1);

namespace App\Livewire\Extensions\OrganizationScope;

use App\Extensions\OrganizationScope\Models\OrganizationUnit;
use App\Extensions\OrganizationScope\OrganizationScopeExtension;
use App\Extensions\OrganizationScope\Services\OrganizationScopeService;
use App\Platform\Iam\IamUserScope;
use App\Platform\UI\Traits\WithCustomPagination;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use App\Platform\UI\Traits\WithTableFilter;
use App\Policies\OrganizationUnitPolicy;
use App\Traits\WithSweetAlert;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

class OrganizationUnitManager extends Component
{
    use WithCustomPagination;
    use WithProgressiveDeferredLoad;
    use WithSweetAlert;
    use WithTableFilter;

    #[Locked]
    public ?int $editingUnitId = null;

    public string $parentId = '';

    public string $code = '';

    public string $name = '';

    public string $type = 'unit';

    public bool $isActive = true;

    public string $filter_type = '';

    public string $filter_status = '';

    public string $filter_parent_id = '';

    public function mount(): void
    {
        $this->authorizeView();

        $this->mountWithProgressiveDeferredLoad();
        $this->mountTableFilter();

        $this->sortColumn = 'name';
        $this->sortDirection = 'asc';
        $this->order = 'asc';
    }

    public function loadDataInit(): void
    {
        $this->authorizeView();
        $this->readyToLoad = true;
    }

    protected function authorizeView(): void
    {
        $user = auth()->user();
        if (! $user || ! app(OrganizationScopeExtension::class)->isEnabled($user)) {
            abort(403, 'Modul Organization Scope tidak aktif atau tidak tersedia.');
        }

        if (! app(OrganizationUnitPolicy::class)->viewAny($user)) {
            abort(403, 'Anda tidak memiliki izin untuk melihat unit organisasi.');
        }
    }

    protected function authorizeManage(): void
    {
        $user = auth()->user();
        if (! $user || ! app(OrganizationScopeExtension::class)->isEnabled($user)) {
            abort(403, 'Modul Organization Scope tidak aktif atau tidak tersedia.');
        }

        if (! app(OrganizationUnitPolicy::class)->create($user)) {
            abort(403, 'Anda tidak memiliki izin untuk mengelola unit organisasi.');
        }
    }

    public function updated(string $propertyName): void
    {
        $this->updatedWithTableFilter($propertyName);
    }

    public function updatedOrder(): void
    {
        $this->sortDirection = strtolower((string) $this->order) === 'desc' ? 'desc' : 'asc';
        $this->resetPage();
    }

    protected function filterDefinitions(): array
    {
        return [
            'filter_type' => [
                'field' => 'type',
                'operator' => 'exact',
            ],
            'filter_status' => [
                'type' => 'callback',
                'callback' => static function (Builder $query, mixed $value): void {
                    if ($value === 'active') {
                        $query->where('is_active', true);
                    } elseif ($value === 'inactive') {
                        $query->where('is_active', false);
                    }
                },
            ],
            'filter_parent_id' => [
                'type' => 'callback',
                'callback' => static function (Builder $query, mixed $value): void {
                    if ($value === 'root') {
                        $query->whereNull('parent_id');
                    } elseif (is_numeric($value) && (int) $value > 0) {
                        $query->where('parent_id', (int) $value);
                    }
                },
            ],
        ];
    }

    public function filterFields(): array
    {
        return [
            [
                'key' => 'filter_type',
                'label' => 'Tipe Unit',
                'type' => 'select2',
                'options' => 'unitTypeOptions',
                'optionValue' => 'value',
                'optionLabel' => 'label',
                'placeholder' => 'Semua Tipe Unit',
                'col' => 'col-md-4',
            ],
            [
                'key' => 'filter_status',
                'label' => 'Status',
                'type' => 'select2',
                'options' => 'statusFilterOptions',
                'optionValue' => 'value',
                'optionLabel' => 'label',
                'placeholder' => 'Semua Status',
                'col' => 'col-md-4',
            ],
            [
                'key' => 'filter_parent_id',
                'label' => 'Induk Unit',
                'type' => 'select2',
                'options' => 'parentFilterOptions',
                'optionValue' => 'value',
                'optionLabel' => 'label',
                'placeholder' => 'Semua Induk Unit',
                'col' => 'col-md-4',
            ],
        ];
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public function unitTypeOptions(): array
    {
        $options = [];
        foreach (OrganizationUnit::TYPES as $value => $label) {
            $options[] = ['value' => $value, 'label' => $label];
        }

        return $options;
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public function statusFilterOptions(): array
    {
        return [
            ['value' => 'active', 'label' => 'Aktif'],
            ['value' => 'inactive', 'label' => 'Nonaktif'],
        ];
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public function parentFilterOptions(): array
    {
        $options = [
            ['value' => 'root', 'label' => 'Hanya Root (Tanpa Induk)'],
        ];

        $tree = app(OrganizationScopeService::class)->buildTreeOptions(onlyActive: false);
        foreach ($tree as $item) {
            $options[] = [
                'value' => $item['value'],
                'label' => $item['label'],
            ];
        }

        return $options;
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public function parentFormOptions(): array
    {
        return array_map(
            static fn (array $item): array => [
                'value' => $item['value'],
                'label' => $item['label'],
            ],
            app(OrganizationScopeService::class)->buildTreeOptions(
                onlyActive: false,
                excludeSubtreeOfId: $this->editingUnitId
            )
        );
    }

    public function search(): Builder
    {
        $query = OrganizationUnit::query()
            ->with(['parent:id,code,name', 'creator:id,name'])
            ->withCount(['children', 'scopes']);

        if ($this->withTrash) {
            $query->onlyTrashed();
        }

        $search = trim((string) $this->textSearch);
        if ($search !== '') {
            $likeOp = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $term = "%{$search}%";
            $query->where(function (Builder $q) use ($likeOp, $term): void {
                $q->where('code', $likeOp, $term)
                    ->orWhere('name', $likeOp, $term)
                    ->orWhere('type', $likeOp, $term);
            });
        }

        $this->applyFilters($query);

        $allowedSorts = ['id', 'code', 'name', 'type', 'is_active', 'created_at'];
        $sortCol = in_array($this->sortColumn, $allowedSorts, true) ? $this->sortColumn : 'name';
        $sortDir = strtolower((string) $this->sortDirection) === 'desc' ? 'desc' : 'asc';

        return $query->orderBy($sortCol, $sortDir);
    }

    public function prepareCreate(): void
    {
        $this->authorizeManage();
        $this->resetForm();
        $this->dispatch('select2:sync-values');
    }

    public function prepareChild(int $parentId): void
    {
        $this->authorizeManage();
        OrganizationUnit::query()->findOrFail($parentId);

        $this->resetForm();
        $this->parentId = (string) $parentId;
        $this->dispatch('select2:sync-values');
        $this->dispatch('open-org-unit-modal');
    }

    public function editUnit(int $id): void
    {
        $this->authorizeManage();

        $unit = OrganizationUnit::query()->findOrFail($id);

        $this->editingUnitId = (int) $unit->id;
        $this->parentId = $unit->parent_id !== null ? (string) $unit->parent_id : '';
        $this->code = (string) $unit->code;
        $this->name = (string) $unit->name;
        $this->type = (string) $unit->type;
        $this->isActive = (bool) $unit->is_active;

        $this->resetValidation();
        $this->dispatch('select2:sync-values');
        $this->dispatch('open-org-unit-modal');
    }

    public function saveUnit(): void
    {
        $this->authorizeManage();

        $this->code = strtoupper(trim($this->code));
        $this->name = trim($this->name);
        $this->type = trim($this->type) !== '' ? trim($this->type) : 'unit';
        $resolvedParentId = $this->parentId !== '' && ctype_digit($this->parentId)
            ? (int) $this->parentId
            : null;

        $uniqueRule = Rule::unique('organization_units', 'code');
        if ($this->editingUnitId !== null) {
            $uniqueRule = $uniqueRule->ignore($this->editingUnitId);
        }

        $this->validate([
            'code' => ['required', 'string', 'max:80', 'regex:/^[A-Za-z0-9._-]+$/', $uniqueRule],
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'type' => ['required', 'string', Rule::in(array_keys(OrganizationUnit::TYPES))],
            'parentId' => ['nullable', 'integer', 'exists:organization_units,id'],
            'isActive' => ['boolean'],
        ], [
            'code.required' => 'Kode unit organisasi wajib diisi.',
            'code.regex' => 'Kode unit hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.',
            'code.unique' => 'Kode unit organisasi ini sudah terdaftar.',
            'name.required' => 'Nama unit organisasi wajib diisi.',
            'name.min' => 'Nama unit minimal 2 karakter.',
            'type.in' => 'Tipe unit organisasi tidak valid.',
            'parentId.exists' => 'Induk unit organisasi tidak ditemukan.',
        ]);

        $isEdit = $this->editingUnitId !== null;

        if ($isEdit) {
            $unit = OrganizationUnit::query()->findOrFail($this->editingUnitId);

            if ($unit->wouldCreateCycle($resolvedParentId)) {
                throw ValidationException::withMessages([
                    'parentId' => 'Induk unit tidak valid karena akan membentuk siklus hirarki.',
                ]);
            }

            $unit->update([
                'parent_id' => $resolvedParentId,
                'code' => $this->code,
                'name' => $this->name,
                'type' => $this->type,
                'is_active' => $this->isActive,
            ]);
        } else {
            $unit = OrganizationUnit::query()->create([
                'parent_id' => $resolvedParentId,
                'code' => $this->code,
                'name' => $this->name,
                'type' => $this->type,
                'is_active' => $this->isActive,
                'created_by' => auth()->id(),
            ]);
        }

        app(OrganizationScopeService::class)->invalidateAll();

        $this->resetForm();
        $this->dispatch('close-org-unit-modal');
        $this->dispatch('select2:sync-values');

        $this->alertMessage(
            'success',
            $isEdit ? 'Unit Diperbarui' : 'Unit Ditambahkan',
            "Unit organisasi '{$unit->code} — {$unit->name}' berhasil disimpan."
        );
    }

    public function toggleActive(int $id): void
    {
        $this->authorizeManage();
        $this->resetValidation();

        $unit = OrganizationUnit::query()->findOrFail($id);
        $unit->update([
            'is_active' => ! $unit->is_active,
        ]);

        app(OrganizationScopeService::class)->invalidateAll();

        $label = $unit->is_active ? 'diaktifkan' : 'dinonaktifkan';
        $this->alertMessage('success', 'Status Diperbarui', "Unit '{$unit->name}' telah {$label}.");
    }

    public function deleteUnit(int $id): void
    {
        $this->authorizeManage();
        $this->resetValidation();

        $unit = OrganizationUnit::withTrashed()->findOrFail($id);

        if ($unit->children()->exists()) {
            $message = "Unit '{$unit->name}' tidak dapat dihapus karena masih memiliki sub-unit turunan.";
            $this->addError('delete', $message);
            $this->alertMessage('error', 'Penghapusan Ditolak', $message);

            return;
        }

        if ($unit->scopes()->where('is_active', true)->exists()) {
            $message = "Unit '{$unit->name}' masih terhubung dengan data scope pengguna aktif.";
            $this->addError('delete', $message);
            $this->alertMessage('error', 'Penghapusan Ditolak', $message);

            return;
        }

        $unitName = $unit->name;

        if ($unit->trashed()) {
            $unit->forceDelete();
        } else {
            $unit->delete();
        }

        app(OrganizationScopeService::class)->invalidateAll();

        $this->alertMessage('success', 'Unit Dihapus', "Unit organisasi '{$unitName}' berhasil dihapus.");
    }

    public function restoreUnit(int $id): void
    {
        $this->authorizeManage();
        $this->resetValidation();

        $unit = OrganizationUnit::onlyTrashed()->findOrFail($id);
        $unit->restore();

        app(OrganizationScopeService::class)->invalidateAll();

        $this->alertMessage('success', 'Unit Dipulihkan', "Unit organisasi '{$unit->name}' berhasil dipulihkan.");
    }

    public function resetForm(): void
    {
        $this->reset(['editingUnitId', 'parentId', 'code', 'name']);
        $this->type = 'unit';
        $this->isActive = true;
        $this->resetValidation();
    }

    /**
     * Compute tree depth map without N+1 queries.
     *
     * @return array<int, int>
     */
    protected function computeDepthMap(): array
    {
        if (! Schema::hasTable('organization_units')) {
            return [];
        }

        $parents = DB::table('organization_units')
            ->whereNull('deleted_at')
            ->pluck('parent_id', 'id')
            ->all();

        $depths = [];
        foreach ($parents as $id => $parentId) {
            $depth = 0;
            $curr = $parentId;
            $visited = [(int) $id => true];

            while ($curr !== null && isset($parents[(int) $curr]) && ! isset($visited[(int) $curr])) {
                $visited[(int) $curr] = true;
                $depth++;
                $curr = $parents[(int) $curr];
            }

            $depths[(int) $id] = $depth;
        }

        return $depths;
    }

    public function render()
    {
        $this->authorizeView();

        $stats = [
            'total' => 0,
            'active' => 0,
            'roots' => 0,
            'linked_scopes' => 0,
        ];

        $units = null;
        $depthMap = [];

        if ($this->readyToLoad && Schema::hasTable('organization_units')) {
            $units = $this->search()->paginate((int) ($this->perPage ?: 10));
            $this->totalData = $units->total();
            $depthMap = $this->computeDepthMap();

            $agg = OrganizationUnit::query()
                ->selectRaw('COUNT(*) as total_cnt')
                ->selectRaw('SUM(CASE WHEN is_active THEN 1 ELSE 0 END) as active_cnt')
                ->selectRaw('SUM(CASE WHEN parent_id IS NULL THEN 1 ELSE 0 END) as root_cnt')
                ->first();

            $linkedScopes = Schema::hasTable('iam_user_scopes')
                ? IamUserScope::query()
                    ->active()
                    ->ofType(IamUserScope::TYPE_ORGANIZATION_UNIT)
                    ->count()
                : 0;

            $stats = [
                'total' => (int) ($agg->total_cnt ?? 0),
                'active' => (int) ($agg->active_cnt ?? 0),
                'roots' => (int) ($agg->root_cnt ?? 0),
                'linked_scopes' => (int) $linkedScopes,
            ];
        }

        $user = auth()->user();
        $canManage = $user !== null && app(OrganizationUnitPolicy::class)->create($user);

        return view('livewire.extensions.organization-scope.organization-unit-manager', [
            'units' => $units,
            'stats' => $stats,
            'depthMap' => $depthMap,
            'canManage' => $canManage,
            'unitTypeLabels' => OrganizationUnit::TYPES,
        ])->layout('layouts.base')->layoutData(['title' => 'Unit Organisasi — Organization Scope']);
    }
}
