<?php

namespace App\Livewire\System\Iam;

use App\Models\Role;
use App\Platform\Audit\SystemAuditLog;
use App\Platform\Audit\UnifiedAuditLogger;
use App\Platform\Iam\SudoModeService;
use App\Platform\Iam\UnifiedAuthorizationService;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use App\Traits\WithCustomPagination;
use App\Traits\WithTableFilter;
use Livewire\Component;

class IamRoleList extends Component
{
    use WithCustomPagination, WithProgressiveDeferredLoad, WithTableFilter;

    public string $search = '';

    public string $filter_system = '';

    public string $filter_level_min = '';

    public string $filter_level_max = '';

    public bool $isEmbedded = false;

    public bool $showCreateRoleModal = false;

    public string $newRoleName = '';

    public int $newRoleLevel = 20;

    public string $newRoleDescription = '';

    public string $cloneFromRoleId = '';

    public function mount()
    {
        $actor = auth()->user();
        if (! $actor || (! $actor->hasRole('SUPER-ADMIN') && ! $actor->can('iam.view') && ! $actor->can('iam.manage'))) {
            abort(403, 'Unauthorized.');
        }

        $this->bulkModel = Role::class;
        $this->mountWithProgressiveDeferredLoad();
    }

    protected function filterDefinitions(): array
    {
        return [
            'filter_system' => [
                'type' => 'callback',
                'callback' => function ($query, $value) {
                    $query->where('is_system', $value === 'yes');
                },
            ],
            'filter_level_min' => [
                'type' => 'callback',
                'callback' => function ($query, $value) {
                    $query->where('level', '>=', (int) $value);
                },
            ],
            'filter_level_max' => [
                'type' => 'callback',
                'callback' => function ($query, $value) {
                    $query->where('level', '<=', (int) $value);
                },
            ],
        ];
    }

    public function filterFields(): array
    {
        return [
            [
                'key' => 'filter_system',
                'label' => 'Tipe Role',
                'type' => 'select',
                'options' => 'systemOptions',
                'placeholder' => 'Semua',
                'col' => 'col-md-4',
            ],
            [
                'key' => 'filter_level_min',
                'label' => 'Level Min',
                'type' => 'select',
                'options' => 'levelOptions',
                'placeholder' => 'Min',
                'col' => 'col-md-4',
            ],
            [
                'key' => 'filter_level_max',
                'label' => 'Level Max',
                'type' => 'select',
                'options' => 'levelOptions',
                'placeholder' => 'Max',
                'col' => 'col-md-4',
            ],
        ];
    }

    public function getSystemOptionsProperty(): array
    {
        return [
            'yes' => 'System Role',
            'no' => 'Custom Role',
        ];
    }

    public function getLevelOptionsProperty(): array
    {
        return [
            10 => 'Level 10 (User)',
            50 => 'Level 50 (Manager)',
            80 => 'Level 80 (Admin)',
            100 => 'Level 100 (Super Admin)',
        ];
    }

    public function search()
    {
        $query = Role::with(['permissions'])
            ->withCount(['users', 'permissions']);

        if ($this->search) {
            $likeOp = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $query->where('name', $likeOp, "%{$this->search}%");
        }

        // Apply filters
        $query = $this->applyFilters($query);

        // Apply sorting (allowlisted)
        $allowedSort = ['id', 'name', 'level', 'is_system', 'created_at', 'updated_at', 'users_count', 'permissions_count'];
        $sortDir = strtolower((string) $this->sortDirection) === 'asc' ? 'asc' : 'desc';
        if ($this->sortColumn && in_array($this->sortColumn, $allowedSort, true)) {
            $query->orderBy($this->sortColumn, $sortDir);
        } else {
            $query->orderByDesc('level')->orderBy('name', 'asc');
        }

        return $query;
    }

    public function openCreateRoleModal(): void
    {
        $actor = auth()->user();
        if (! $actor || (! $actor->hasRole('SUPER-ADMIN') && ! $actor->can('iam.manage'))) {
            abort(403, 'Unauthorized.');
        }

        $this->reset(['newRoleName', 'newRoleDescription', 'cloneFromRoleId']);
        $maxLevel = $actor->hasRole('SUPER-ADMIN') ? 90 : max(1, $actor->highestRoleLevel() - 1);
        $this->newRoleLevel = min(20, $maxLevel);
        $this->resetValidation();
        $this->showCreateRoleModal = true;
    }

    public function closeCreateRoleModal(): void
    {
        $this->showCreateRoleModal = false;
        $this->reset(['newRoleName', 'newRoleDescription', 'cloneFromRoleId']);
        $this->resetValidation();
    }

    public function createRole(): void
    {
        $actor = auth()->user();
        if (! $actor || (! $actor->hasRole('SUPER-ADMIN') && ! $actor->can('iam.manage'))) {
            abort(403, 'Unauthorized.');
        }

        $maxAllowedLevel = $actor->hasRole('SUPER-ADMIN')
            ? 99
            : max(1, $actor->highestRoleLevel() - 1);

        $normalizedName = strtoupper(trim(preg_replace('/\s+/', '-', $this->newRoleName) ?? ''));
        $this->newRoleName = $normalizedName;

        $this->validate([
            'newRoleName' => ['required', 'string', 'min:2', 'max:60', 'regex:/^[A-Z0-9][A-Z0-9_\-]*$/', 'unique:roles,name'],
            'newRoleLevel' => ['required', 'integer', 'min:1', 'max:'.$maxAllowedLevel],
            'newRoleDescription' => ['nullable', 'string', 'max:255'],
            'cloneFromRoleId' => ['nullable', 'integer', 'exists:roles,id'],
        ], [
            'newRoleName.required' => 'Nama role wajib diisi.',
            'newRoleName.regex' => 'Nama role hanya boleh huruf, angka, tanda hubung (-), atau garis bawah (_).',
            'newRoleName.unique' => 'Nama role tersebut sudah terdaftar.',
            'newRoleLevel.max' => "Level hirarki maksimal yang dapat Anda tetapkan adalah {$maxAllowedLevel}.",
        ]);

        if ($normalizedName === 'SUPER-ADMIN') {
            abort(403, 'Nama role SUPER-ADMIN dicadangkan oleh sistem.');
        }

        $newRole = Role::create([
            'name' => $normalizedName,
            'level' => (int) $this->newRoleLevel,
            'description' => trim($this->newRoleDescription) !== '' ? trim($this->newRoleDescription) : null,
            'is_system' => false,
            'guard_name' => 'web',
        ]);

        $clonedFrom = null;
        if ($this->cloneFromRoleId !== '') {
            $source = Role::with('permissions')->find((int) $this->cloneFromRoleId);
            if ($source instanceof Role) {
                $sourceLevel = (int) ($source->level ?? Role::getDefaultLevel($source->name));
                if ($actor->hasRole('SUPER-ADMIN') || $actor->highestRoleLevel() > $sourceLevel) {
                    $perms = $source->permissions;
                    if (! $actor->hasRole('SUPER-ADMIN')) {
                        $perms = $perms->filter(static fn ($p): bool => $actor->can($p->name));
                    }
                    $newRole->syncPermissions($perms);
                    $clonedFrom = $source->name;
                }
            }
        }

        app(UnifiedAuthorizationService::class)->invalidateAllCache();

        UnifiedAuditLogger::record(
            stream: SystemAuditLog::STREAM_IAM,
            action: 'role.created',
            subject: $newRole,
            newValues: [
                'name' => $newRole->name,
                'level' => $newRole->level,
                'description' => $newRole->description,
                'cloned_from' => $clonedFrom,
            ],
            module: 'iam',
        );

        $this->closeCreateRoleModal();
        $this->dispatch('sweet-alert', icon: 'success', title: 'Role Dibuat', text: "Role kustom [{$newRole->name}] berhasil ditambahkan.");
    }

    public function getTemplateRoleOptionsProperty(): array
    {
        $actor = auth()->user();
        $query = Role::query()->orderByDesc('level')->orderBy('name');
        if ($actor && ! $actor->hasRole('SUPER-ADMIN')) {
            $query->where('level', '<', $actor->highestRoleLevel());
        }

        return $query->get(['id', 'name', 'level'])->mapWithKeys(
            static fn (Role $r): array => [(string) $r->id => "{$r->name} (Lv. ".(int) ($r->level ?? 10).')']
        )->all();
    }

    public function cloneRole(int $roleId)
    {
        $actor = auth()->user();
        if (! $actor || (! $actor->hasRole('SUPER-ADMIN') && ! $actor->can('iam.manage'))) {
            abort(403, 'Unauthorized.');
        }

        $sourceRole = Role::with(['permissions'])->findOrFail($roleId);
        $sourceLevel = (int) ($sourceRole->level ?? Role::getDefaultLevel($sourceRole->name));

        if (strtoupper($sourceRole->name) === 'SUPER-ADMIN' || $sourceLevel >= 100) {
            if (! $actor->hasRole('SUPER-ADMIN')) {
                abort(403, 'Hanya SUPER-ADMIN yang dapat menggandakan role SUPER-ADMIN.');
            }
            app(SudoModeService::class)->ensureActive('Sudo Mode diperlukan untuk menggandakan role SUPER-ADMIN.');
        } elseif (! $actor->hasRole('SUPER-ADMIN') && $actor->highestRoleLevel() <= $sourceLevel) {
            abort(403, 'Anda tidak dapat menggandakan role dengan level otoritas lebih tinggi atau setara.');
        }

        $clonedLevel = $actor->hasRole('SUPER-ADMIN')
            ? min($sourceLevel, 80)
            : min($sourceLevel, max(1, $actor->highestRoleLevel() - 1));

        $newRole = Role::create([
            'name' => $sourceRole->name.'_copy_'.now()->timestamp,
            'level' => $clonedLevel,
            'description' => $sourceRole->description,
            'is_system' => false,
            'guard_name' => $sourceRole->guard_name,
        ]);

        $permsToSync = $sourceRole->permissions;
        if (! $actor->hasRole('SUPER-ADMIN')) {
            $permsToSync = $permsToSync->filter(static fn ($p): bool => $actor->can($p->name));
        }
        $newRole->syncPermissions($permsToSync);

        app(UnifiedAuthorizationService::class)->invalidateAllCache();

        UnifiedAuditLogger::record(
            stream: SystemAuditLog::STREAM_IAM,
            action: 'role.created',
            subject: $newRole,
            newValues: ['cloned_from' => $sourceRole->name],
            module: 'iam',
        );

        $this->dispatch('sweet-alert', icon: 'success', title: 'Role Cloned', text: 'Role berhasil di-clone.');
    }

    public function deleteRole(int $roleId)
    {
        $actor = auth()->user();
        if (! $actor || (! $actor->hasRole('SUPER-ADMIN') && ! $actor->can('iam.manage'))) {
            abort(403, 'Unauthorized.');
        }

        $role = Role::findOrFail($roleId);

        $isSystem = (bool) $role->is_system;
        if ($isSystem || strtoupper($role->name) === 'SUPER-ADMIN') {
            $this->dispatch('sweet-alert', icon: 'error', title: 'Gagal', text: 'System role tidak dapat dihapus.');

            return;
        }

        $targetLevel = (int) ($role->level ?? Role::getDefaultLevel($role->name));
        if (! $actor->hasRole('SUPER-ADMIN') && $actor->highestRoleLevel() <= $targetLevel) {
            abort(403, 'Anda tidak dapat menghapus role dengan level otoritas lebih tinggi atau setara.');
        }

        $roleName = $role->name;
        $role->delete();

        app(UnifiedAuthorizationService::class)->invalidateAllCache();

        UnifiedAuditLogger::record(
            stream: SystemAuditLog::STREAM_IAM,
            action: 'role.deleted',
            metadata: ['description' => "Menghapus role: {$roleName}"],
            module: 'iam',
            severity: 'warning',
        );

        $this->dispatch('sweet-alert', icon: 'success', title: 'Role Terhapus', text: 'Role berhasil dihapus permanen.');
    }

    public function authorizeBulkAction(string $action, mixed $target): bool
    {
        $actor = auth()->user();
        if (! $actor || (! $actor->hasRole('SUPER-ADMIN') && ! $actor->can('iam.manage'))) {
            return false;
        }

        if ($target instanceof Role) {
            $isSystem = (bool) $target->is_system || strtoupper((string) $target->name) === 'SUPER-ADMIN';
            if (in_array($action, ['delete', 'force_delete'], true) && $isSystem) {
                return false;
            }

            if (! $actor->hasRole('SUPER-ADMIN')) {
                $targetLevel = (int) ($target->level ?? Role::getDefaultLevel($target->name));
                if ($actor->highestRoleLevel() <= $targetLevel) {
                    return false;
                }
            }
        }

        return true;
    }

    public function render()
    {
        $view = view('livewire.system.iam.iam-role-list', [
            'data' => $this->readyToLoad ? $this->search()->paginate($this->perPage) : null,
        ]);

        if (! $this->isEmbedded) {
            $view->layout('layouts.base')->layoutData(['title' => 'IAM Center — Roles']);
        }

        return $view;
    }
}
