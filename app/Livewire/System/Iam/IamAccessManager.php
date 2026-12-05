<?php

namespace App\Livewire\System\Iam;

use App\Models\Iam\IamPermissionGroup;
use App\Models\Iam\IamUserOverride;
use App\Models\Permission;
use App\Models\Role;
use App\Platform\Audit\SystemAuditLog;
use App\Platform\Audit\UnifiedAuditLogger;
use App\Platform\Iam\UnifiedAuthorizationService;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

class IamAccessManager extends Component
{
    public $selectedRoleId = null;

    public array $selectedPermissions = [];

    public array $originalPermissions = [];

    public string $permissionSearch = '';

    protected $listeners = ['refreshAccessManager' => '$refresh'];

    public function mount(?int $roleId = null)
    {
        $hasMeta = Schema::hasTable('iam_role_metadata');
        $roles = Role::when($hasMeta, fn ($q) => $q->with('metadata'))
            ->orderBy('level', 'desc')
            ->orderBy('name')
            ->get();

        if ($roleId && $roles->contains('id', $roleId)) {
            $this->selectedRoleId = $roleId;
        } else {
            // Default ke ADMIN jika ada, jika tidak role kedua atau pertama
            $adminRole = $roles->firstWhere('name', 'ADMIN') ?? $roles->firstWhere('name', 'ADMINISTRATOR') ?? $roles->firstWhere('name', '!=', 'SUPER-ADMIN') ?? $roles->first();
            $this->selectedRoleId = $adminRole?->id;
        }

        $this->loadRolePermissions();
    }

    public function selectRole(int $roleId): void
    {
        $this->selectedRoleId = $roleId;
        $this->loadRolePermissions();
    }

    public function loadRolePermissions(): void
    {
        $this->selectedPermissions = [];
        $this->originalPermissions = [];

        if (! $this->selectedRoleId) {
            return;
        }

        $role = Role::find($this->selectedRoleId);
        if (! $role) {
            return;
        }

        if ($role->name === 'SUPER-ADMIN') {
            // SUPER-ADMIN automatically has all permissions
            $this->selectedPermissions = Permission::pluck('name')->toArray();
            $this->originalPermissions = $this->selectedPermissions;
        } else {
            $this->selectedPermissions = $role->permissions()->pluck('name')->toArray();
            $this->originalPermissions = $this->selectedPermissions;
        }
    }

    public function getHasUnsavedChangesProperty(): bool
    {
        sort($this->selectedPermissions);
        $orig = $this->originalPermissions;
        sort($orig);

        return $this->selectedPermissions !== $orig;
    }

    public function getSelectedRoleProperty(): ?Role
    {
        if (! $this->selectedRoleId) {
            return null;
        }

        $relations = Schema::hasTable('iam_role_metadata') ? ['metadata', 'permissions'] : ['permissions'];

        return Role::with($relations)->find($this->selectedRoleId);
    }

    public function togglePermission(string $permName): void
    {
        $role = $this->selectedRole;
        if (! $role || $role->name === 'SUPER-ADMIN') {
            return;
        }

        // TTD Rule: Role USER cannot be granted signature permissions
        if ($role->name === 'USER' && str_starts_with($permName, 'signature.')) {
            $this->dispatch('toastMagic', status: 'warning', title: 'Akses Ditolak', message: 'Sesuai kebijakan keamanan, role USER tidak diperbolehkan memiliki hak penandatanganan dokumen (TTD).');
            $this->dispatch('sweet-alert', icon: 'warning', title: 'Akses Ditolak', text: 'Sesuai kebijakan keamanan, role USER tidak diperbolehkan memiliki hak penandatanganan dokumen (TTD).');

            return;
        }

        if (in_array($permName, $this->selectedPermissions, true)) {
            $this->selectedPermissions = array_values(array_diff($this->selectedPermissions, [$permName]));
        } else {
            $this->selectedPermissions[] = $permName;
        }
    }

    public function selectAllInGroup(int $groupId): void
    {
        $role = $this->selectedRole;
        if (! $role || $role->name === 'SUPER-ADMIN') {
            return;
        }

        $hasGroupItems = Schema::hasTable('iam_permission_group_items');
        $group = $hasGroupItems
            ? IamPermissionGroup::with('items.permission')->find($groupId)
            : IamPermissionGroup::with('permissions')->find($groupId);
        if (! $group) {
            return;
        }

        $permNames = $hasGroupItems
            ? $group->items->pluck('permission.name')->filter()->toArray()
            : $group->permissions->pluck('name')->filter()->toArray();

        // Enforce TTD prohibition for role USER
        if ($role->name === 'USER') {
            $permNames = array_filter($permNames, fn ($p) => ! str_starts_with($p, 'signature.'));
        }

        $this->selectedPermissions = array_values(array_unique(array_merge($this->selectedPermissions, $permNames)));
    }

    public function deselectAllInGroup(int $groupId): void
    {
        $role = $this->selectedRole;
        if (! $role || $role->name === 'SUPER-ADMIN') {
            return;
        }

        $hasGroupItems = Schema::hasTable('iam_permission_group_items');
        $group = $hasGroupItems
            ? IamPermissionGroup::with('items.permission')->find($groupId)
            : IamPermissionGroup::with('permissions')->find($groupId);
        if (! $group) {
            return;
        }

        $permNames = $hasGroupItems
            ? $group->items->pluck('permission.name')->filter()->toArray()
            : $group->permissions->pluck('name')->filter()->toArray();
        $this->selectedPermissions = array_values(array_diff($this->selectedPermissions, $permNames));
    }

    public function discardChanges(): void
    {
        $this->selectedPermissions = $this->originalPermissions;
        $this->dispatch('permissions-saved', permissions: $this->selectedPermissions);
        $this->dispatch('toastMagic', status: 'info', title: 'Dibatalkan', message: 'Perubahan izin telah dikembalikan ke kondisi awal.');
        $this->dispatch('sweet-alert', icon: 'info', title: 'Dibatalkan', text: 'Perubahan izin telah dikembalikan ke kondisi awal.');
    }

    public function savePermissions(?array $permissions = null): void
    {
        $role = $this->selectedRole;
        if (! $role) {
            $this->dispatch('toastMagic', status: 'error', title: 'Gagal', message: 'Role tidak ditemukan.');
            $this->dispatch('sweet-alert', icon: 'error', title: 'Gagal', text: 'Role tidak ditemukan.');

            return;
        }

        if ($role->name === 'SUPER-ADMIN') {
            $this->dispatch('toastMagic', status: 'warning', title: 'Protected System Role', message: 'Role SUPER-ADMIN memiliki seluruh hak akses secara otomatis (Bypass). Konfigurasi tidak dapat diubah.');
            $this->dispatch('sweet-alert', icon: 'warning', title: 'Protected System Role', text: 'Role SUPER-ADMIN memiliki seluruh hak akses secara otomatis (Bypass). Konfigurasi tidak dapat diubah.');

            return;
        }

        if ($permissions !== null) {
            $this->selectedPermissions = $permissions;
        }

        // Enforce TTD restriction
        if ($role->name === 'USER') {
            $this->selectedPermissions = array_values(array_filter($this->selectedPermissions, fn ($p) => ! str_starts_with($p, 'signature.')));
        }

        $oldPermissions = $role->permissions()->pluck('name')->toArray();
        $newPermissions = $this->selectedPermissions;

        // Sync with Spatie
        $role->syncPermissions($newPermissions);

        // Audit Log
        UnifiedAuditLogger::record(
            stream: SystemAuditLog::STREAM_IAM,
            action: 'role.permission_synced',
            subject: $role,
            oldValues: ['permissions' => $oldPermissions],
            newValues: ['permissions' => $newPermissions],
            metadata: ['description' => "Memperbarui permissions untuk role {$role->name} (".count($newPermissions).' izin aktif)'],
            module: 'iam',
        );

        // Invalidate IAM engine cache
        app(UnifiedAuthorizationService::class)->invalidateAllCache();

        $this->originalPermissions = $this->selectedPermissions;

        $this->dispatch('permissions-saved', permissions: $this->selectedPermissions);
        $this->dispatch('toastMagic', status: 'success', title: 'Berhasil Disimpan', message: "Pengaturan permission untuk role {$role->name} berhasil diperbarui.");
        $this->dispatch('sweet-alert', icon: 'success', title: 'Berhasil Disimpan', text: "Pengaturan permission untuk role {$role->name} berhasil diperbarui.");
    }

    public function render()
    {
        $hasMeta = Schema::hasTable('iam_role_metadata');
        $hasGroupItems = Schema::hasTable('iam_permission_group_items');

        $roles = Role::with($hasMeta ? ['metadata', 'permissions'] : ['permissions'])
            ->withCount(['users', 'permissions'])
            ->orderBy('level', 'desc')
            ->orderBy('name')
            ->get();

        $groupsQuery = $hasGroupItems
            ? IamPermissionGroup::with(['items.permission' => function ($q) {
                $q->orderBy('name');
            }])
            : IamPermissionGroup::with(['permissions' => function ($q) {
                $q->orderBy('name');
            }]);

        $groups = $groupsQuery->where('is_active', true)->orderBy('sort_order')->get();

        // Calculate card styling and metadata
        $roleCards = $roles->map(function ($r) use ($hasMeta) {
            $meta = $hasMeta ? $r->metadata : null;
            $name = $r->name;
            $isSuperAdmin = ($name === 'SUPER-ADMIN');
            $style = match ($name) {
                'SUPER-ADMIN' => [
                    'card_bg' => 'bg-indigo-50/50 dark:bg-indigo-950/20 border-indigo-200 dark:border-indigo-800/60',
                    'badge_bg' => 'bg-indigo-100 text-indigo-800 dark:bg-indigo-900/60 dark:text-indigo-200 border-indigo-300',
                    'icon' => 'ni ni-shield-star',
                    'icon_color' => 'text-indigo-600 dark:text-indigo-400',
                    'ring_active' => 'ring-2 ring-indigo-500 shadow-md',
                    'desc' => 'Pengelolaan penuh aplikasi dan seluruh modul IAM (Protected System Role).',
                ],
                'ADMINISTRATOR', 'ADMIN' => [
                    'card_bg' => 'bg-emerald-50/50 dark:bg-emerald-950/20 border-emerald-200 dark:border-emerald-800/60',
                    'badge_bg' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/60 dark:text-emerald-200 border-emerald-300',
                    'icon' => 'ni ni-shield-check',
                    'icon_color' => 'text-emerald-600 dark:text-emerald-400',
                    'ring_active' => 'ring-2 ring-emerald-500 shadow-md',
                    'desc' => 'Administrator aplikasi dengan permission global yang dapat dikonfigurasi.',
                ],
                'USER' => [
                    'card_bg' => 'bg-slate-50 dark:bg-slate-800/40 border-slate-200 dark:border-slate-700',
                    'badge_bg' => 'bg-slate-200 text-slate-800 dark:bg-slate-700 dark:text-slate-200 border-slate-300',
                    'icon' => 'ni ni-user',
                    'icon_color' => 'text-slate-600 dark:text-slate-400',
                    'ring_active' => 'ring-2 ring-slate-500 shadow-md',
                    'desc' => 'Pengguna standar dengan akses terbatas sesuai kebijakan operasional.',
                ],
                default => [
                    'card_bg' => 'bg-amber-50/50 dark:bg-amber-950/20 border-amber-200 dark:border-amber-800/60',
                    'badge_bg' => 'bg-amber-100 text-amber-800 dark:bg-amber-900/60 dark:text-amber-200 border-amber-300',
                    'icon' => 'ni ni-layers',
                    'icon_color' => 'text-amber-600 dark:text-amber-400',
                    'ring_active' => 'ring-2 ring-amber-500 shadow-md',
                    'desc' => $meta?->description ?? $r->description ?? "Role operasional khusus: {$name}",
                ],
            };

            return [
                'model' => $r,
                'name' => $name,
                'display_name' => $meta?->display_name ?? $name,
                'is_system' => $meta?->is_system ?? $r->is_system ?? in_array($name, ['SUPER-ADMIN', 'ADMINISTRATOR', 'ADMIN', 'USER']),
                'is_super_admin' => $isSuperAdmin,
                'users_count' => $r->users_count,
                'permissions_count' => $isSuperAdmin ? 'Semua (Bypass)' : $r->permissions_count,
                'style' => $style,
            ];
        });

        // Search filter on permissions
        $search = strtolower(trim($this->permissionSearch));

        $totalOverrides = Schema::hasTable('iam_user_overrides') ? IamUserOverride::active()->count() : 0;

        return view('livewire.system.iam.iam-access-manager', [
            'roles' => $roles,
            'roleCards' => $roleCards,
            'groups' => $groups,
            'hasMeta' => $hasMeta,
            'selectedRole' => $this->selectedRole,
            'hasUnsavedChanges' => $this->hasUnsavedChanges,
            'search' => $search,
            'totalRoles' => $roles->count(),
            'totalPermissions' => Permission::count(),
            'totalOverrides' => $totalOverrides,
        ])
            ->layout('layouts.base')
            ->layoutData(['title' => 'IAM Center — Pengaturan Akses & Role Permissions']);
    }
}
