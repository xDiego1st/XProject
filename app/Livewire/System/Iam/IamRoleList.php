<?php

namespace App\Livewire\System\Iam;

use App\Models\Iam\IamRoleMetadata;
use App\Models\Role;
use App\Platform\Audit\SystemAuditLog;
use App\Platform\Audit\UnifiedAuditLogger;
use App\Platform\Iam\SudoModeService;
use App\Platform\Iam\UnifiedAuthorizationService;
use App\Traits\WithCustomPagination;
use App\Traits\WithTableFilter;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

class IamRoleList extends Component
{
    use WithCustomPagination, WithTableFilter;

    public string $search = '';

    public string $filter_system = '';

    public string $filter_level_min = '';

    public string $filter_level_max = '';

    public bool $isEmbedded = false;

    public function mount()
    {
        $this->bulkModel = Role::class;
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
        $hasMeta = Schema::hasTable('iam_role_metadata');
        $query = Role::with($hasMeta ? ['metadata', 'permissions'] : ['permissions'])
            ->withCount(['users', 'permissions']);

        if ($this->search) {
            $likeOp = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $query->where(function ($q) use ($likeOp, $hasMeta) {
                $q->where('name', $likeOp, "%{$this->search}%");
                if ($hasMeta) {
                    $q->orWhereHas('metadata', fn ($sub) => $sub->where('display_name', $likeOp, "%{$this->search}%"));
                }
            });
        }

        // Apply filters
        $query = $this->applyFilters($query);

        // Apply sorting
        if ($this->sortColumn) {
            $query->orderBy($this->sortColumn, $this->sortDirection);
        } else {
            $query->orderByDesc('level')->orderBy('name', 'asc');
        }

        return $query;
    }

    public function cloneRole(int $roleId)
    {
        if (! auth()->user()?->hasRole('SUPER-ADMIN') && ! auth()->user()?->can('iam.manage')) {
            abort(403, 'Unauthorized.');
        }

        $hasMeta = Schema::hasTable('iam_role_metadata');
        $sourceRole = Role::with($hasMeta ? ['permissions', 'metadata'] : ['permissions'])->findOrFail($roleId);

        if (strtoupper($sourceRole->name) === 'SUPER-ADMIN' || (int) ($sourceRole->level ?? 0) >= 100) {
            app(SudoModeService::class)->ensureActive('Sudo Mode diperlukan untuk menggandakan role SUPER-ADMIN.');
        }

        $newRole = Role::create([
            'name' => $sourceRole->name.'_copy_'.now()->timestamp,
            'level' => min((int) ($sourceRole->level ?? 10), 80),
            'description' => $sourceRole->description,
            'is_system' => false,
            'guard_name' => $sourceRole->guard_name,
        ]);

        $newRole->syncPermissions($sourceRole->permissions);

        if ($hasMeta) {
            $sourceMetadata = $sourceRole->metadata;
            if ($sourceMetadata) {
                $sourceMetadata->replicate([
                    'role_id', 'is_system', 'created_at', 'updated_at', 'created_by', 'updated_by',
                ])->fill([
                    'role_id' => $newRole->id,
                    'display_name' => $sourceMetadata->display_name.' (Copy)',
                    'is_system' => false,
                    'created_by' => auth()->id(),
                ])->save();
            } else {
                IamRoleMetadata::create([
                    'role_id' => $newRole->id,
                    'display_name' => $newRole->name,
                    'is_system' => false,
                    'created_by' => auth()->id(),
                ]);
            }
        }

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
        if (! auth()->user()?->hasRole('SUPER-ADMIN') && ! auth()->user()?->can('iam.manage')) {
            abort(403, 'Unauthorized.');
        }

        $hasMeta = Schema::hasTable('iam_role_metadata');
        $role = Role::with($hasMeta ? 'metadata' : [])->findOrFail($roleId);

        $isSystem = (bool) $role->is_system || ($hasMeta && (bool) $role->metadata?->is_system);
        if ($isSystem || strtoupper($role->name) === 'SUPER-ADMIN') {
            $this->dispatch('sweet-alert', icon: 'error', title: 'Gagal', text: 'System role tidak dapat dihapus.');

            return;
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
            if ($action === 'delete' && $isSystem) {
                return false;
            }
        }

        return true;
    }

    public function render()
    {
        $view = view('livewire.system.iam.iam-role-list', [
            'data' => $this->search()->paginate($this->perPage),
        ]);

        if (! $this->isEmbedded) {
            $view->layout('layouts.base')->layoutData(['title' => 'IAM Center — Roles']);
        }

        return $view;
    }
}
