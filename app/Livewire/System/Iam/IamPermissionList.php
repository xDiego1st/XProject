<?php

namespace App\Livewire\System\Iam;

use App\Models\Iam\IamPermissionGroup;
use App\Models\Iam\IamPermissionGroupItem;
use App\Models\Permission;
use App\Platform\Audit\SystemAuditLog;
use App\Platform\Audit\UnifiedAuditLogger;
use App\Platform\Iam\UnifiedAuthorizationService;
use App\Traits\WithCustomPagination;
use App\Traits\WithTableFilter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;

class IamPermissionList extends Component
{
    use WithCustomPagination, WithTableFilter;

    public string $search = '';

    public bool $isEmbedded = false;

    public function mount()
    {
        $actor = auth()->user();
        if (! $actor || (! $actor->hasRole('SUPER-ADMIN') && ! $actor->can('iam.view') && ! $actor->can('iam.manage'))) {
            abort(403, 'Unauthorized.');
        }

        $this->bulkModel = Permission::class;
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
                    $hasGroupItems = Schema::hasTable('iam_permission_group_items');
                    if ($value === 'uncategorized') {
                        if ($hasGroupItems) {
                            $query->whereDoesntHave('groupItems');
                        } else {
                            $query->whereNull('group_id');
                        }
                    } else {
                        if ($hasGroupItems) {
                            $query->whereHas('groupItems', fn ($q) => $q->where('group_id', $value));
                        } else {
                            $query->where('group_id', $value);
                        }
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
        $hasGroupItems = Schema::hasTable('iam_permission_group_items');
        $query = Permission::with($hasGroupItems ? ['groupItems.group', 'roles', 'users'] : ['group', 'roles', 'users']);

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

        // Tambahkan mapping baru
        if (Schema::hasTable('iam_permission_group_items')) {
            IamPermissionGroupItem::where('permission_id', $this->targetPermissionId)->delete();
            IamPermissionGroupItem::create([
                'group_id' => $groupId,
                'permission_id' => $this->targetPermissionId,
            ]);
        } else {
            Permission::where('id', $this->targetPermissionId)->update(['group_id' => $groupId]);
        }

        $this->closeCategoryModal();
        $this->dispatch('sweet-alert', icon: 'success', title: 'Berhasil', text: 'Kategori berhasil disimpan.');
    }

    public function render()
    {
        $allPerms = Permission::all();
        $hasGroupItems = Schema::hasTable('iam_permission_group_items');

        $view = view('livewire.system.iam.iam-permission-list', [
            'data' => $this->search()->paginate($this->perPage),
            'totalPermissions' => $allPerms->count(),
            'totalGroups' => IamPermissionGroup::count(),
            'highRiskCount' => $allPerms->filter(fn ($p) => $p->is_dangerous)->count(),
            'uncategorizedCount' => $hasGroupItems
                ? Permission::doesntHave('groupItems')->count()
                : Permission::whereNull('group_id')->count(),
        ]);

        if (! $this->isEmbedded) {
            $view->layout('layouts.base')->layoutData(['title' => 'IAM Center — Permissions']);
        }

        return $view;
    }
}
