<?php

namespace App\Livewire\System\Iam;

use App\Models\Iam\IamPermissionGroup;
use App\Models\Iam\IamRoleMetadata;
use App\Models\Permission;
use App\Models\Role;
use App\Platform\Audit\SystemAuditLog;
use App\Platform\Audit\UnifiedAuditLogger;
use App\Platform\Iam\SudoModeService;
use App\Platform\Iam\UnifiedAuthorizationService;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Spatie\Permission\PermissionRegistrar;

class IamRoleDetail extends Component
{
    #[Locked]
    public int $roleId;

    public $role;

    public $activeTab = 'permissions';

    public $display_name;

    public $description;

    public $level;

    public $color;

    public $groupedPermissions = [];

    public $selectedPermissions = [];

    public string $sudoPassword = '';

    public function mount(int $id)
    {
        $this->roleId = $id;
        $this->loadRole();
        $this->loadPermissions();
    }

    public function loadRole()
    {
        $hasMeta = Schema::hasTable('iam_role_metadata');
        $this->role = Role::with($hasMeta ? ['metadata', 'users'] : ['users'])->findOrFail($this->roleId);
        $this->display_name = ($hasMeta ? $this->role->metadata?->display_name : null) ?? $this->role->name;
        $this->description = ($hasMeta ? $this->role->metadata?->description : null) ?? $this->role->description ?? '';
        $this->level = ($hasMeta ? $this->role->metadata?->level : null) ?? $this->role->level ?? 10;
        $this->color = ($hasMeta ? $this->role->metadata?->color : null) ?? 'primary';

        $this->selectedPermissions = $this->role->permissions->pluck('name')->toArray();
    }

    public function loadPermissions()
    {
        $permissions = Permission::all();
        $hasGroupItems = Schema::hasTable('iam_permission_group_items');
        $groups = $hasGroupItems
            ? IamPermissionGroup::with('items.permission')->orderBy('sort_order')->get()
            : IamPermissionGroup::with('permissions')->orderBy('sort_order')->get();

        $this->groupedPermissions = [];
        $assignedIds = [];

        foreach ($groups as $group) {
            $perms = [];
            if ($hasGroupItems) {
                foreach ($group->items as $item) {
                    if ($item->permission) {
                        $perms[] = $item->permission;
                        $assignedIds[] = $item->permission->id;
                    }
                }
            } else {
                foreach ($group->permissions as $perm) {
                    $perms[] = $perm;
                    $assignedIds[] = $perm->id;
                }
            }
            if (count($perms) > 0) {
                $this->groupedPermissions[$group->display_name] = $perms;
            }
        }

        // Uncategorized
        $uncategorized = $permissions->filter(function ($p) use ($assignedIds) {
            return ! in_array($p->id, $assignedIds);
        });

        if ($uncategorized->count() > 0) {
            $this->groupedPermissions['Uncategorized'] = $uncategorized->values()->toArray();
        }
    }

    public function switchTab($tab)
    {
        $this->activeTab = $tab;
    }

    public function togglePermissionGroup($groupName)
    {
        if (! isset($this->groupedPermissions[$groupName])) {
            return;
        }

        $perms = collect($this->groupedPermissions[$groupName])->pluck('name')->toArray();

        $allSelected = true;
        foreach ($perms as $p) {
            if (! in_array($p, $this->selectedPermissions)) {
                $allSelected = false;
                break;
            }
        }

        if ($allSelected) {
            // Uncheck all in group
            $this->selectedPermissions = array_values(array_diff($this->selectedPermissions, $perms));
        } else {
            // Check all in group
            $this->selectedPermissions = array_unique(array_merge($this->selectedPermissions, $perms));
        }
    }

    public function updateRole()
    {
        if (! auth()->user()?->hasRole('SUPER-ADMIN') && ! auth()->user()?->can('iam.manage')) {
            abort(403, 'Unauthorized.');
        }

        $this->validate([
            'display_name' => 'required|string|max:150',
            'description' => 'nullable|string|max:1000',
            'level' => 'required|integer|min:1|max:100',
            'color' => 'required|string|max:20',
        ]);

        if (strtoupper($this->role->name) === 'SUPER-ADMIN' || (int) $this->level >= 100) {
            $sudo = app(SudoModeService::class);
            if (! $sudo->isActive()) {
                if ($this->sudoPassword !== '') {
                    $actor = auth()->user();
                    if (! $actor || ! $sudo->confirm($actor, $this->sudoPassword)) {
                        $this->addError('sudoPassword', 'Kata sandi konfirmasi (Sudo Mode) tidak valid.');

                        return;
                    }
                    $this->sudoPassword = '';
                } else {
                    $sudo->ensureActive('Sudo Mode diperlukan untuk memodifikasi role SUPER-ADMIN atau level >= 100.');
                }
            }
        }

        $this->role->update([
            'level' => (int) $this->level,
            'description' => $this->description,
        ]);

        // Update Metadata if legacy table exists
        if (Schema::hasTable('iam_role_metadata')) {
            if ($this->role->metadata) {
                $this->role->metadata->update([
                    'display_name' => $this->display_name,
                    'description' => $this->description,
                    'level' => $this->level,
                    'color' => $this->color,
                    'updated_by' => auth()->id(),
                ]);
            } else {
                IamRoleMetadata::create([
                    'role_id' => $this->role->id,
                    'display_name' => $this->display_name,
                    'description' => $this->description,
                    'level' => $this->level,
                    'color' => $this->color,
                    'is_system' => false,
                    'created_by' => auth()->id(),
                ]);
            }
        }

        // Sync permissions
        $oldPerms = collect($this->role->permissions)->pluck('name')->toArray();
        $this->role->syncPermissions($this->selectedPermissions);

        // Clear cache
        app(UnifiedAuthorizationService::class)->invalidateAllCache();
        app()->make(PermissionRegistrar::class)->forgetCachedPermissions();

        UnifiedAuditLogger::record(
            stream: SystemAuditLog::STREAM_IAM,
            action: 'role.updated',
            subject: $this->role,
            oldValues: ['permissions' => $oldPerms],
            newValues: ['permissions' => $this->selectedPermissions],
            module: 'iam',
        );

        $this->dispatch('sweet-alert', icon: 'success', title: 'Berhasil', text: 'Data role dan permissions berhasil diperbarui.');
    }

    public function render()
    {
        return view('livewire.system.iam.iam-role-detail')
            ->layout('layouts.base')
            ->layoutData(['title' => 'IAM Center — Role Detail']);
    }
}
