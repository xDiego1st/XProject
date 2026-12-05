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
