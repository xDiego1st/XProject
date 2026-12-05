<?php

namespace App\Livewire\System\Iam;

use App\Models\Iam\IamPermissionGroup;
use App\Models\Permission;
use App\Models\Role;
use App\Platform\Audit\SystemAuditLog;
use App\Platform\Audit\UnifiedAuditLogger;
use App\Platform\Iam\SudoModeService;
use App\Platform\Iam\UnifiedAuthorizationService;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use App\Traits\WithSweetAlert;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Spatie\Permission\PermissionRegistrar;

class IamRoleDetail extends Component
{
    use WithProgressiveDeferredLoad;
    use WithSweetAlert;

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
        $actor = auth()->user();
        if (! $actor || (! $actor->hasRole('SUPER-ADMIN') && ! $actor->can('iam.view') && ! $actor->can('iam.manage'))) {
            abort(403, 'Unauthorized.');
        }

        $this->roleId = $id;
        $this->loadRole();
        $this->mountWithProgressiveDeferredLoad();

        if ($this->readyToLoad) {
            $this->loadPermissions();
        }
    }

    public function loadDataInit(): void
    {
        $this->readyToLoad = true;
        $this->loadPermissions();
    }

    public function loadRole()
    {
        $this->role = Role::with(['users'])->findOrFail($this->roleId);
        $this->display_name = $this->role->name;
        $this->description = $this->role->description ?? '';
        $this->level = $this->role->level ?? 10;
        $this->color = 'primary';

        $this->selectedPermissions = $this->role->permissions->pluck('name')->toArray();
    }

    public function loadPermissions()
    {
        $permissions = Permission::all();
        $groups = IamPermissionGroup::with('permissions')->orderBy('sort_order')->get();

        $this->groupedPermissions = [];
        $assignedIds = [];

        foreach ($groups as $group) {
            $perms = [];
            foreach ($group->permissions as $perm) {
                $perms[] = $perm;
                $assignedIds[] = $perm->id;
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
        $actor = auth()->user();
        if (! $actor || (! $actor->hasRole('SUPER-ADMIN') && ! $actor->can('iam.manage'))) {
            abort(403, 'Unauthorized.');
        }

        $this->validate([
            'display_name' => 'required|string|max:150',
            'description' => 'nullable|string|max:1000',
            'level' => 'required|integer|min:1|max:100',
            'color' => 'required|string|max:20',
        ]);

        // Always re-fetch role from locked $roleId to prevent model tampering
        $role = Role::with(['permissions'])->findOrFail($this->roleId);
        $this->role = $role;

        $currentLevel = (int) ($role->level ?? Role::getDefaultLevel($role->name));
        $requestedLevel = (int) $this->level;
        $isSuperAdminTarget = strtoupper($role->name) === 'SUPER-ADMIN' || $currentLevel >= 100 || $requestedLevel >= 100;

        if ($isSuperAdminTarget) {
            if (! $actor->hasRole('SUPER-ADMIN')) {
                abort(403, 'Hanya SUPER-ADMIN yang dapat memodifikasi role SUPER-ADMIN atau menetapkan level >= 100.');
            }

            $sudo = app(SudoModeService::class);
            if (! $sudo->isActive()) {
                if ($this->sudoPassword !== '') {
                    if (! $sudo->confirm($actor, $this->sudoPassword)) {
                        $this->addError('sudoPassword', 'Kata sandi konfirmasi (Sudo Mode) tidak valid.');

                        return;
                    }
                    $this->sudoPassword = '';
                } else {
                    $sudo->ensureActive('Sudo Mode diperlukan untuk memodifikasi role SUPER-ADMIN atau level >= 100.');
                }
            }
        } elseif (! $actor->hasRole('SUPER-ADMIN')) {
            if ($actor->highestRoleLevel() <= max($currentLevel, $requestedLevel)) {
                abort(403, 'Anda tidak dapat memodifikasi role dengan level otoritas lebih tinggi atau setara, maupun menaikkan level melebihi batas otoritas Anda.');
            }
        }

        $candidatePermissions = array_values(array_unique(array_filter(array_map('strval', (array) $this->selectedPermissions))));
        if (strtoupper($role->name) === 'USER') {
            $candidatePermissions = array_values(array_filter($candidatePermissions, static fn (string $p): bool => ! str_starts_with($p, 'signature.')));
        }
        $candidatePermissions = Permission::whereIn('name', $candidatePermissions)->pluck('name')->all();

        $oldPerms = $role->permissions->pluck('name')->toArray();

        if (! $actor->hasRole('SUPER-ADMIN')) {
            foreach (array_diff($candidatePermissions, $oldPerms) as $addedPerm) {
                if (! $actor->can($addedPerm)) {
                    abort(403, "Anda tidak dapat memberikan izin [{$addedPerm}] yang tidak Anda miliki.");
                }
            }
        }

        $this->selectedPermissions = $candidatePermissions;

        $role->update([
            'level' => $requestedLevel,
            'description' => $this->description,
        ]);

        // Sync permissions (do not modify SUPER-ADMIN bypass permissions)
        if (strtoupper($role->name) !== 'SUPER-ADMIN') {
            $role->syncPermissions($this->selectedPermissions);
        }

        // Clear cache
        app(UnifiedAuthorizationService::class)->invalidateAllCache();
        app()->make(PermissionRegistrar::class)->forgetCachedPermissions();

        UnifiedAuditLogger::record(
            stream: SystemAuditLog::STREAM_IAM,
            action: 'role.updated',
            subject: $role,
            oldValues: ['permissions' => $oldPerms, 'level' => $currentLevel],
            newValues: ['permissions' => $this->selectedPermissions, 'level' => $requestedLevel],
            module: 'iam',
        );

        $this->alertMessageSuccess('Berhasil', 'Data role dan permissions berhasil diperbarui.');
    }

    public function render()
    {
        return view('livewire.system.iam.iam-role-detail')
            ->layout('layouts.base')
            ->layoutData(['title' => 'IAM Center — Role Detail']);
    }
}
