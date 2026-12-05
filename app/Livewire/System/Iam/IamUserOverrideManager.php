<?php

namespace App\Livewire\System\Iam;

use App\Models\Iam\IamUserOverride;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Platform\Audit\SystemAuditLog;
use App\Platform\Audit\UnifiedAuditLogger;
use App\Platform\Iam\UnifiedAuthorizationService;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use App\Traits\WithCustomPagination;
use Livewire\Attributes\Locked;
use Livewire\Component;

class IamUserOverrideManager extends Component
{
    use WithCustomPagination, WithProgressiveDeferredLoad;

    public string $search = '';

    public string $filterRole = '';

    #[Locked]
    public ?int $selectedUserId = null;

    public ?User $selectedUser = null;

    public bool $showManageModal = false;

    // Form inputs for managing deny override
    public array $denyReasons = [];

    protected $listeners = ['refreshUserOverrides' => '$refresh'];

    public function mount()
    {
        $actor = auth()->user();
        if (! $actor || (! $actor->hasRole('SUPER-ADMIN') && ! $actor->can('iam.view') && ! $actor->can('iam.manage'))) {
            abort(403, 'Unauthorized.');
        }

        $this->perPage = 10;
        $this->mountWithProgressiveDeferredLoad();
    }

    public function openManageModal(int $userId): void
    {
        $actor = auth()->user();
        if (! $actor || (! $actor->hasRole('SUPER-ADMIN') && ! $actor->can('iam.manage'))) {
            abort(403, 'Unauthorized.');
        }

        $targetUser = User::with(['roles.permissions', 'permissionOverrides.permission'])->findOrFail($userId);
        if (! $actor->hasRole('SUPER-ADMIN') && ! $actor->canManage($targetUser)) {
            abort(403, 'Anda tidak memiliki otoritas hierarki untuk mengelola override pengguna ini.');
        }

        $this->selectedUserId = $targetUser->id;
        $this->selectedUser = $targetUser;
        $this->denyReasons = [];

        // Pre-fill existing deny reasons
        foreach ($this->selectedUser->permissionOverrides as $override) {
            if ($override->effect === 'deny') {
                $this->denyReasons[$override->permission_id] = $override->reason;
            }
        }

        $this->showManageModal = true;
    }

    public function closeManageModal(): void
    {
        $this->showManageModal = false;
        $this->selectedUserId = null;
        $this->selectedUser = null;
        $this->denyReasons = [];
    }

    public function toggleDenyOverride(int $permissionId): void
    {
        $actor = auth()->user();
        if (! $actor || (! $actor->hasRole('SUPER-ADMIN') && ! $actor->can('iam.manage'))) {
            abort(403, 'Unauthorized.');
        }

        if (! $this->selectedUserId) {
            return;
        }

        // Re-fetch from locked $selectedUserId to prevent model tampering
        $targetUser = User::with(['roles.permissions', 'permissionOverrides.permission'])->find($this->selectedUserId);
        if (! $targetUser) {
            return;
        }

        if (! $actor->hasRole('SUPER-ADMIN') && ! $actor->canManage($targetUser)) {
            abort(403, 'Anda tidak memiliki otoritas hierarki untuk mengelola override pengguna ini.');
        }

        $this->selectedUser = $targetUser;

        // SUPER-ADMIN immunity
        if ($this->selectedUser->hasRole('SUPER-ADMIN')) {
            $this->dispatch('sweet-alert', icon: 'warning', title: 'Protected Role', text: 'Pengguna dengan role SUPER-ADMIN tidak dapat dibatasi oleh Deny Override.');

            return;
        }

        $permission = Permission::find($permissionId);

        if (! $permission) {
            $this->dispatch('sweet-alert', icon: 'error', title: 'Gagal', text: 'Permission tidak valid.');

            return;
        }

        $existing = IamUserOverride::withTrashed()
            ->where('user_id', $this->selectedUser->id)
            ->where('permission_id', $permissionId)
            ->first();

        if ($existing && ! $existing->trashed() && $existing->effect === 'deny') {
            $overrideId = $existing->id;
            $existing->forceDelete();

            UnifiedAuditLogger::record(
                stream: SystemAuditLog::STREAM_IAM,
                action: 'user.override_removed',
                subject: $this->selectedUser,
                oldValues: ['override_id' => $overrideId, 'permission' => $permission->name],
                metadata: ['description' => "Mencabut blokir (Deny Override) untuk izin {$permission->name} milik user {$this->selectedUser->name}"],
                module: 'iam',
                severity: 'warning',
            );

            unset($this->denyReasons[$permissionId]);
            $this->dispatch('sweet-alert', icon: 'success', title: 'Izin Dipulihkan', text: "Izin {$permission->name} kembali diizinkan sesuai konfigurasi role.");
        } else {
            $reason = trim($this->denyReasons[$permissionId] ?? '');
            if (empty($reason)) {
                $reason = 'Pengecualian akses individual oleh administrator';
            }

            if ($existing) {
                if ($existing->trashed()) {
                    $existing->restore();
                }
                $existing->update([
                    'effect' => 'deny',
                    'reason' => $reason,
                    'granted_by' => auth()->id(),
                    'is_active' => true,
                ]);
                $override = $existing;
            } else {
                $override = IamUserOverride::create([
                    'user_id' => $this->selectedUser->id,
                    'permission_id' => $permissionId,
                    'effect' => 'deny',
                    'reason' => $reason,
                    'granted_by' => auth()->id(),
                    'is_active' => true,
                ]);
            }

            UnifiedAuditLogger::record(
                stream: SystemAuditLog::STREAM_IAM,
                action: 'user.override_added',
                subject: $this->selectedUser,
                newValues: ['override_id' => $override->id, 'permission' => $permission->name, 'reason' => $reason],
                metadata: ['description' => "Menambahkan blokir (Deny Override) untuk izin {$permission->name} milik user {$this->selectedUser->name}. Alasan: {$reason}"],
                module: 'iam',
            );

            $this->dispatch('sweet-alert', icon: 'success', title: 'Izin Diblokir', text: "Izin {$permission->name} berhasil diblokir khusus untuk pengguna ini.");
        }

        // Invalidate IAM Cache for user
        app(UnifiedAuthorizationService::class)->invalidateCache($this->selectedUser);

        // Reload user relations
        $this->selectedUser = User::with(['roles.permissions', 'permissionOverrides.permission'])->findOrFail($this->selectedUser->id);
    }

    public function render()
    {
        if (! $this->readyToLoad) {
            return view('livewire.system.iam.iam-user-override-manager', [
                'users' => null,
                'rolesList' => [],
                'totalUsers' => 0,
                'usersWithOverride' => 0,
                'totalDenyOverrides' => 0,
                'totalSuperAdmins' => 0,
            ])
                ->layout('layouts.base')
                ->layoutData(['title' => 'IAM Center — User Permission Overrides']);
        }

        $query = User::with(['roles', 'permissionOverrides']);

        if (! empty($this->search)) {
            $search = strtolower($this->search);
            $query->where(function ($q) use ($search) {
                $q->whereRaw('LOWER(name) LIKE ?', ["%{$search}%"])
                    ->orWhereRaw('LOWER(email) LIKE ?', ["%{$search}%"])
                    ->orWhereRaw('LOWER(username) LIKE ?', ["%{$search}%"]);
            });
        }

        if (! empty($this->filterRole)) {
            $query->whereHas('roles', function ($q) {
                $q->where('name', $this->filterRole);
            });
        }

        $users = $query->orderBy('name')->paginate($this->perPage);

        $rolesList = Role::orderBy('name')->pluck('name')->toArray();

        return view('livewire.system.iam.iam-user-override-manager', [
            'users' => $users,
            'rolesList' => $rolesList,
            'totalUsers' => User::count(),
            'usersWithOverride' => IamUserOverride::active()->distinct('user_id')->count('user_id'),
            'totalDenyOverrides' => IamUserOverride::active()->denies()->count(),
            'totalSuperAdmins' => User::whereHas('roles', fn ($q) => $q->where('name', 'SUPER-ADMIN'))->count(),
        ])
            ->layout('layouts.base')
            ->layoutData(['title' => 'IAM Center — User Permission Overrides']);
    }
}
