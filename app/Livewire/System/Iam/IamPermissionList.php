<?php

namespace App\Livewire\System\Iam;

use App\Models\Iam\IamPermissionGroup;
use App\Models\Permission;
use App\Platform\Audit\SystemAuditLog;
use App\Platform\Audit\UnifiedAuditLogger;
use App\Platform\Iam\UnifiedAuthorizationService;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use App\Traits\WithCustomPagination;
use App\Traits\WithTableFilter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;

class IamPermissionList extends Component
{
    use WithCustomPagination, WithProgressiveDeferredLoad, WithTableFilter;

    public string $search = '';

    public bool $isEmbedded = false;

    public function mount()
    {
        $actor = auth()->user();
        if (! $actor || (! $actor->hasRole('SUPER-ADMIN') && ! $actor->can('iam.view') && ! $actor->can('iam.manage'))) {
            abort(403, 'Unauthorized.');
        }

        $this->bulkModel = Permission::class;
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
            'filter_group' => [
                'type' => 'callback',
                'callback' => function ($query, $value) {
                    if ($value === 'uncategorized') {
                        $query->whereNull('group_id');
                    } else {
                        $query->where('group_id', $value);
                    }
                },
            ],
        ];
    }

    public function filterFields(): array
    {
        return [
            [
                'key' => 'filter_group',
                'label' => 'Permission Group',
                'type' => 'select',
                'options' => 'groupOptions',
                'placeholder' => 'Semua Group',
                'col' => 'col-md-6',
            ],
        ];
    }

    public function getGroupOptionsProperty(): array
    {
        $groups = IamPermissionGroup::orderBy('sort_order')->pluck('display_name', 'id')->toArray();
        $groups['uncategorized'] = 'Uncategorized';

        return $groups;
    }

    public function search()
    {
        $query = Permission::with(['group', 'roles', 'users']);

        if ($this->search) {
            $likeOp = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $query->where('name', $likeOp, "%{$this->search}%");
        }

        $query = $this->applyFilters($query);

        $allowedSort = ['id', 'name', 'guard_name', 'created_at', 'updated_at'];
        $sortDir = strtolower((string) $this->sortDirection) === 'asc' ? 'asc' : 'desc';
        if ($this->sortColumn && in_array($this->sortColumn, $allowedSort, true)) {
            $query->orderBy($this->sortColumn, $sortDir);
        } else {
            $query->orderBy('name', 'asc');
        }

        return $query;
    }

    public function createPermission($name)
    {
        if (! auth()->user()?->hasRole('SUPER-ADMIN') && ! auth()->user()?->can('iam.manage')) {
            abort(403, 'Unauthorized.');
        }

        $validated = Validator::make(
            ['name' => trim((string) $name)],
            ['name' => 'required|string|unique:permissions,name|max:255'],
            ['name.unique' => 'Permission dengan nama tersebut sudah ada.']
        )->validate();

        $perm = Permission::create(['name' => $validated['name'], 'guard_name' => 'web']);
        app(UnifiedAuthorizationService::class)->invalidateAllCache();

        UnifiedAuditLogger::record(
            stream: SystemAuditLog::STREAM_IAM,
            action: 'permission.created',
            subject: $perm,
            module: 'iam',
        );

        $this->dispatch('sweet-alert', icon: 'success', title: 'Berhasil', text: 'Permission baru berhasil dibuat.');
    }

    public bool $showCategoryModal = false;

    #[Locked]
    public ?int $targetPermissionId = null;

    public ?int $selectedGroupId = null;

    public string $newGroupName = '';

    public function openCategoryModal($permissionId)
    {
        if (! auth()->user()?->hasRole('SUPER-ADMIN') && ! auth()->user()?->can('iam.manage')) {
            abort(403, 'Unauthorized.');
        }

        $permission = Permission::findOrFail((int) $permissionId);
        $this->targetPermissionId = $permission->id;
        $this->selectedGroupId = null;
        $this->newGroupName = '';
        $this->showCategoryModal = true;
    }

    public function closeCategoryModal()
    {
        $this->showCategoryModal = false;
        $this->targetPermissionId = null;
        $this->selectedGroupId = null;
        $this->newGroupName = '';
    }

    public function saveCategory()
    {
        if (! auth()->user()?->hasRole('SUPER-ADMIN') && ! auth()->user()?->can('iam.manage')) {
            abort(403, 'Unauthorized.');
        }

        if (! $this->targetPermissionId) {
            return;
        }

        // Validasi
        if (! $this->selectedGroupId && empty(trim($this->newGroupName))) {
            $this->addError('category_input', 'Pilih group yang ada atau masukkan nama group baru.');

            return;
        }

        $groupId = $this->selectedGroupId;

        // Buat grup baru jika diisi
        if (empty($groupId) && ! empty(trim($this->newGroupName))) {
            $group = IamPermissionGroup::create([
                'name' => Str::slug($this->newGroupName),
                'display_name' => $this->newGroupName,
                'description' => 'Created via quick add',
                'color' => 'primary',
                'icon' => 'ni-folder',
                'sort_order' => IamPermissionGroup::count() + 1,
            ]);
            $groupId = $group->id;
        }

        Permission::where('id', $this->targetPermissionId)->update(['group_id' => $groupId]);

        $this->closeCategoryModal();
        $this->dispatch('sweet-alert', icon: 'success', title: 'Berhasil', text: 'Kategori berhasil disimpan.');
    }

    public function render()
    {
        if (! $this->readyToLoad) {
            $view = view('livewire.system.iam.iam-permission-list', [
                'data' => null,
                'totalPermissions' => 0,
                'totalGroups' => 0,
                'highRiskCount' => 0,
                'uncategorizedCount' => 0,
            ]);

            if (! $this->isEmbedded) {
                $view->layout('layouts.base')->layoutData(['title' => 'IAM Center — Permissions']);
            }

            return $view;
        }

        $allPerms = Permission::all();

        $view = view('livewire.system.iam.iam-permission-list', [
            'data' => $this->search()->paginate($this->perPage),
            'totalPermissions' => $allPerms->count(),
            'totalGroups' => IamPermissionGroup::count(),
            'highRiskCount' => $allPerms->filter(fn ($p) => $p->is_dangerous)->count(),
            'uncategorizedCount' => Permission::whereNull('group_id')->count(),
        ]);

        if (! $this->isEmbedded) {
            $view->layout('layouts.base')->layoutData(['title' => 'IAM Center — Permissions']);
        }

        return $view;
    }
}
