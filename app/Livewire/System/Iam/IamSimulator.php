<?php

namespace App\Livewire\System\Iam;

use App\Models\Iam\IamUserOverride;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Platform\Iam\IamSimulatorService;
use App\Platform\Iam\UnifiedAuthorizationService;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use App\Traits\WithSweetAlert;
use Livewire\Component;

class IamSimulator extends Component
{
    use WithProgressiveDeferredLoad;
    use WithSweetAlert;

    public ?int $selectedUserId = null;

    public string $selectedPermission = '';

    public bool $simulationRun = false;

    public array $simulationResult = [];

    public function mount()
    {
        $actor = auth()->user();
        if (! $actor || (! $actor->hasRole('SUPER-ADMIN') && ! $actor->can('iam.view') && ! $actor->can('iam.manage'))) {
            abort(403, 'Unauthorized.');
        }

        $this->mountWithProgressiveDeferredLoad();

        if ($this->readyToLoad) {
            $this->hydrateSimulatorDefaults();
        }
    }

    public function loadDataInit(): void
    {
        $this->readyToLoad = true;
        $this->hydrateSimulatorDefaults();
    }

    private function hydrateSimulatorDefaults(): void
    {
        if ($this->selectedUserId === null) {
            $defaultUser = User::query()->select(['id'])->first();
            if ($defaultUser) {
                $this->selectedUserId = $defaultUser->id;
            }
        }

        if ($this->selectedPermission === '') {
            $defaultPerm = Permission::query()->select(['name'])->first();
            if ($defaultPerm) {
                $this->selectedPermission = $defaultPerm->name;
            }
        }
    }

    public function simulate(): void
    {
        $actor = auth()->user();
        if (! $actor || (! $actor->hasRole('SUPER-ADMIN') && ! $actor->can('iam.view') && ! $actor->can('iam.manage'))) {
            abort(403, 'Unauthorized.');
        }

        $this->validate([
            'selectedUserId' => 'required|exists:users,id',
            'selectedPermission' => 'required|string',
        ]);

        $user = User::with(['roles.permissions', 'permissionOverrides.permission'])->find($this->selectedUserId);
        if (! $user) {
            $this->alertMessageError('Gagal', 'Pengguna tidak ditemukan.');

            return;
        }

        $authService = app(UnifiedAuthorizationService::class);
        $sources = $authService->getPermissionSources($user, $this->selectedPermission);
        $simResult = app(IamSimulatorService::class)->simulate($user, $this->selectedPermission);

        $permissionModel = Permission::where('name', $this->selectedPermission)->first();

        // Enforce TTD rule trace step
        $isTtd = str_starts_with($this->selectedPermission, 'signature.');
        $hasUserRole = $user->hasRole('USER');
        $isTtdBlocked = ($isTtd && $hasUserRole);

        $this->simulationResult = [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'roles' => $user->roles->pluck('name')->toArray(),
            ],
            'permission' => [
                'name' => $this->selectedPermission,
                'human_label' => $permissionModel?->human_label ?? $this->selectedPermission,
                'is_dangerous' => $permissionModel?->is_dangerous ?? false,
            ],
            'is_super_admin' => $sources['is_super_admin'],
            'is_ttd_blocked' => $isTtdBlocked,
            'effective_result' => $simResult->granted ? 'ALLOW' : 'DENY',
            'winning_step' => $sources['winning_step'] ?? null,
            'reason' => $simResult->reason,
            'trace' => $sources['steps'] ?? ($sources['trace'] ?? []),
            'role_breakdown' => $sources['role_breakdown'],
        ];

        $this->simulationRun = true;
    }

    public function render()
    {
        if (! $this->readyToLoad) {
            return view('livewire.system.iam.iam-simulator', [
                'users' => collect(),
                'permissions' => collect(),
                'totalUsers' => 0,
                'totalPermissions' => 0,
                'totalRoles' => 0,
                'totalOverrides' => 0,
            ])
                ->layout('layouts.base')
                ->layoutData(['title' => 'IAM Center — Access Simulator']);
        }

        $users = User::with('roles')->orderBy('name')->get();
        $permissions = Permission::orderBy('name')->get();

        return view('livewire.system.iam.iam-simulator', [
            'users' => $users,
            'permissions' => $permissions,
            'totalUsers' => User::count(),
            'totalPermissions' => Permission::count(),
            'totalRoles' => Role::count(),
            'totalOverrides' => IamUserOverride::active()->denies()->count(),
        ])
            ->layout('layouts.base')
            ->layoutData(['title' => 'IAM Center — Access Simulator']);
    }
}
