<?php

namespace App\Livewire\Data;

use App\Exports\UserExport;
use App\Models\User;
use App\Platform\Audit\SystemAuditLog;
use App\Platform\Audit\UnifiedAuditLogger;
use App\Platform\Auth\AuthSessionInvalidator;
use App\Platform\Iam\SudoModeService;
use App\Platform\Iam\UnifiedAuthorizationService;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use App\Traits\WithCustomPagination;
use App\Traits\WithTableFilter;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class TableUserList extends Component
{
    use WithCustomPagination, WithProgressiveDeferredLoad, WithTableFilter;

    // View Mode ('table' or 'grid')
    public string $viewMode = 'table';

    // Role hierarchy sorting ('desc' = highest to lowest by default, 'asc' = lowest to highest)
    public string $sortByRole = 'desc';

    #[Locked]
    public string $scopeKey = 'ALL';  // Default

    #[Locked]
    public $f_role;

    public $status_account = null;

    // Filter properties (managed by WithTableFilter)
    public $filter_name = '';

    public $filter_username = '';

    public $filter_email = '';

    public $filter_role = '';

    public $filter_2fa = '';

    public $filter_status = '';

    public $showUserModal = false;

    public $editingUserId = null;

    // Change Role Modal State (Khusus SUPER-ADMIN)
    public bool $showChangeRoleModal = false;

    public ?int $targetUserId = null;

    public ?string $targetUserName = null;

    public ?string $targetUserUsername = null;

    public ?string $targetUserCurrentRole = null;

    public ?string $selectedNewRole = null;

    public string $sudoPassword = '';

    protected $queryString = [
        'viewMode' => ['as' => 'view', 'except' => 'table'],
        'sortByRole' => ['as' => 'role_order', 'except' => 'desc'],
    ];

    public function toggleRoleOrder(): void
    {
        $this->sortByRole = $this->sortByRole === 'desc' ? 'asc' : 'desc';
        $this->resetPage();
    }

    protected $listeners = [
        'reloadTable' => '$refresh',
    ];

    // ═══════════════════════════════════════════════════════
    // FILTER DEFINITIONS (required by WithTableFilter)
    // ═══════════════════════════════════════════════════════

    protected function filterDefinitions(): array
    {
        return [
            'filter_name' => ['field' => 'name', 'operator' => 'like'],
            'filter_username' => ['field' => 'username', 'operator' => 'like'],
            'filter_email' => ['field' => 'email', 'operator' => 'like'],
            'filter_role' => [
                'type' => 'relation',
                'relation' => 'roles',
                'field' => 'name',
                'operator' => 'exact',
            ],
            'filter_2fa' => [
                'type' => 'callback',
                'callback' => function ($query, $value) {
                    if ($value === 'enable') {
                        $query->whereNotNull('two_factor_secret');
                    } elseif ($value === 'disable') {
                        $query->whereNull('two_factor_secret');
                    }
                },
            ],
            'filter_status' => [
                'type' => 'callback',
                'callback' => function ($query, $value) {
                    if ($value === 'active') {
                        $query->where(function ($q): void {
                            $q->where('status_account', 1)->orWhereNull('status_account');
                        });
                    } elseif ($value === 'suspended') {
                        $query->where('status_account', 0);
                    }
                },
            ],
        ];
    }

    public function filterFields(): array
    {
        return [
            [
                'key' => 'filter_name',
                'label' => 'Nama / Email',
                'type' => 'text',
                'placeholder' => 'Cari Nama/Email...',
                'col' => 'col-md-3 col-sm-6',
            ],
            [
                'key' => 'filter_role',
                'label' => 'Role Pengguna',
                'type' => 'select2',
                'options' => 'roleOptions',
                'placeholder' => 'Semua Role',
                'col' => 'col-md-3 col-sm-6',
            ],
            [
                'key' => 'filter_2fa',
                'label' => '2FA Status',
                'type' => 'select2',
                'options' => 'twoFaOptions',
                'placeholder' => 'Semua 2FA',
                'col' => 'col-md-3 col-sm-6',
            ],
            [
                'key' => 'filter_status',
                'label' => 'Status Akun',
                'type' => 'select2',
                'options' => 'accountStatusOptions',
                'placeholder' => 'Semua Status',
                'col' => 'col-md-3 col-sm-6',
            ],
        ];
    }

    public function roleOptions(): array
    {
        $user = Auth::user();
        $query = Role::orderBy('name');
        if ($user && ! $user->hasRole('SUPER-ADMIN')) {
            $actorLevel = (int) ($user->roles()->max('level') ?? 0);
            $userRoleNames = $user->getRoleNames()->toArray();
            $query->where('level', '<', $actorLevel);
            if (! empty($userRoleNames)) {
                $query->whereNotIn('name', $userRoleNames);
            }
        }

        $roles = $query->get();
        $options = [];
        foreach ($roles as $role) {
            $meta = config("roles.{$role->name}");
            $label = $meta['label'] ?? $role->name;
            $options[$role->name] = $label !== $role->name ? "{$label} ({$role->name})" : $label;
        }

        return $options;
    }

    // Select options for the 2FA filter
    public $twoFaOptions = [
        ['value' => 'enable', 'label' => 'Enable'],
        ['value' => 'disable', 'label' => 'Disable'],
    ];

    public $accountStatusOptions = [
        ['value' => 'active', 'label' => 'Aktif'],
        ['value' => 'suspended', 'label' => 'Ditangguhkan (Non-Aktif)'],
    ];

    /**
     * Additional properties to reset beyond filter keys.
     */
    protected function filterableProperties(): array
    {
        return [
            'filter_name',
            'filter_username',
            'filter_email',
            'filter_role',
            'filter_2fa',
            'filter_status',
            'textSearch',
        ];
    }

    // ═══════════════════════════════════════════════════════
    // LIFECYCLE
    // ═══════════════════════════════════════════════════════

    public function updated($propertyName)
    {
        // Delegate to trait for filter logic
        $this->updatedWithTableFilter($propertyName);
    }

    public function mount(?string $role = 'all')
    {
        $this->bulkModel = User::class;
        $this->f_role = $this->resolveRole($role ?? 'all');
        $this->viewMode = session('user_view_mode', request('view', 'table'));
        try {
            $this->authorize('viewAny', [User::class, $this->f_role]);
        } catch (AuthorizationException $e) {
            session()->flash('error', $e->getMessage());

            $this->redirectRoute('admin.dashboard');
        }

        $this->mountWithProgressiveDeferredLoad();
    }

    private function resolveRole(string $slug): string
    {
        if (strtoupper($slug) === 'ALL') {
            return 'ALL';
        }

        $direct = Role::whereRaw('LOWER(name) = ?', [strtolower($slug)])->first();
        if ($direct) {
            return $direct->name;
        }

        $normalized = str_replace(['-', '_'], ' ', strtolower($slug));
        $matched = Role::whereRaw('LOWER(name) = ?', [$normalized])->first();
        if ($matched) {
            return $matched->name;
        }

        $rolesConfig = config('roles', []);
        foreach ($rolesConfig as $roleName => $meta) {
            $label = strtolower($meta['label'] ?? '');
            $keySlug = strtolower(Str::slug($roleName));
            $labelSlug = strtolower(Str::slug($label));
            $cleaned = strtolower($slug);

            if ($cleaned === $keySlug || $cleaned === $labelSlug || $normalized === strtolower($roleName) || $normalized === $label) {
                return $roleName;
            }
        }

        $aliases = [
            'administrator' => 'ADMIN',
            'admin' => 'ADMIN',
            'superadmin' => 'SUPER-ADMIN',
            'super-admin' => 'SUPER-ADMIN',
            'manager' => 'MANAGER',
            'user' => 'USER',
        ];

        return $aliases[strtolower($slug)] ?? $slug;
    }

    public function setViewMode(string $mode): void
    {
        $this->viewMode = in_array($mode, ['card', 'grid', 'table', 'list'])
            ? ($mode === 'list' ? 'table' : ($mode === 'card' ? 'grid' : $mode))
            : 'table';
        session(['user_view_mode' => $this->viewMode]);
    }

    public function exportExcel()
    {
        $actor = Auth::user();
        if (! $actor || (! $actor->hasRole('SUPER-ADMIN') && ! $actor->can('users.view') && ! $actor->can('user.view'))) {
            $this->alertMessage('warning', 'Akses Ditolak', 'Anda tidak memiliki izin untuk melakukan export data user.', 2500);

            return;
        }

        // 1. Dapatkan filter yang sedang aktif
        $filters = [
            'role' => $this->filter_role,
            'selected' => $this->selected,  // Sertakan data yang dicentang
            'excluded_ids' => $this->selectAllMatching ? $this->excludedIds : [],
        ];

        // 2. Kirim background job menggunakan string alias (akan dibaca dari job-registry.php)
        $this->startJob('export.users', [
            $filters,
        ]);

        $this->dispatch('close-modal');
    }

    public function render()
    {
        $userStats = [
            'total' => 0,
            'two_fa' => 0,
            'verified' => 0,
            'trashed' => 0,
        ];
        $data = null;

        if ($this->readyToLoad) {
            $activeRole = ! empty($this->filter_role) ? $this->filter_role : $this->f_role;

            $baseQuery = User::query();
            $this->applyUserRoleFilter($baseQuery);
            if ($activeRole && $activeRole !== 'ALL') {
                $baseQuery->whereHas('roles', fn ($q) => $q->whereRaw('LOWER(name) = ?', [strtolower($activeRole)]));
                if (strtoupper($activeRole) === 'USER') {
                    $baseQuery->whereDoesntHave('roles', fn ($q) => $q->where('level', '>', 10)->orWhereIn('name', ['SUPER-ADMIN', 'ADMIN', 'MANAGER']));
                }
            }

            $statsRow = (clone $baseQuery)
                ->selectRaw('COUNT(*) as total, COUNT(two_factor_secret) as two_fa, COUNT(email_verified_at) as verified')
                ->first();

            $trashedCount = tap(User::onlyTrashed(), function ($tq) use ($activeRole) {
                $this->applyUserRoleFilter($tq);
                if ($activeRole && $activeRole !== 'ALL') {
                    $tq->whereHas('roles', fn ($sq) => $sq->whereRaw('LOWER(name) = ?', [strtolower($activeRole)]));
                    if (strtoupper($activeRole) === 'USER') {
                        $tq->whereDoesntHave('roles', fn ($sq) => $sq->where('level', '>', 10)->orWhereIn('name', ['SUPER-ADMIN', 'ADMIN', 'MANAGER']));
                    }
                }
            })->count();

            $userStats = [
                'total' => (int) ($statsRow->total ?? 0),
                'two_fa' => (int) ($statsRow->two_fa ?? 0),
                'verified' => (int) ($statsRow->verified ?? 0),
                'trashed' => $trashedCount,
            ];

            $data = $this->search()->paginate($this->perPage, ['*'], 'page');
        }

        return view('livewire.data.table-user-list', [
            'data' => $data,
            'userStats' => $userStats,
        ])->layout('layouts.base')->layoutData(['title' => 'Daftar Pengguna']);
    }

    // ═══════════════════════════════════════════════════════
    // SEARCH & QUERY
    // ═══════════════════════════════════════════════════════

    public function search()
    {
        // 1) Initialize query object
        $query = User::query()
            ->with(['roles']);

        // Terapkan filter berdasarkan role user
        $this->applyUserRoleFilter($query);

        // Hitung total semua data sebelum filter pencarian
        $this->totalAllData = (clone $query)->count();

        // ✅ Apply reusable filter system
        $this->applyFilters($query);

        // Terapkan filter pencarian berdasarkan textSearch
        $this->applyTextSearchFilter($query);

        // Terapkan filter berdasarkan variabel tertentu (status, verify_status)
        $this->applyVariableFilter($query);

        // Hitung total data yang cocok dengan pencarian
        $this->totalData = $query->count();

        // Subquery role level:
        // SUPER-ADMIN = 100, ADMIN = 80, MANAGER = 50, USER = 10, Tanpa Role = 0
        $roleLevelSubquery = DB::table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('model_has_roles.model_type', User::class)
            ->whereColumn('model_has_roles.model_id', 'users.id')
            ->selectRaw("COALESCE(MAX(
                CASE
                    WHEN roles.level > 0 THEN roles.level
                    WHEN UPPER(roles.name) = 'SUPER-ADMIN' THEN 100
                    WHEN UPPER(roles.name) = 'ADMIN' THEN 80
                    WHEN UPPER(roles.name) = 'MANAGER' THEN 50
                    WHEN UPPER(roles.name) = 'USER' THEN 10
                    ELSE 0
                END
            ), 0)");

        $query->select('users.*')
            ->selectSub($roleLevelSubquery, 'user_role_level');

        if ($this->sortByRole === 'asc') {
            $query->orderBy('user_role_level', 'asc');
        } elseif ($this->sortByRole === 'desc') {
            $query->orderByDesc('user_role_level');
        }

        return $query->orderBy('users.created_at', $this->order);
    }

    private function applyUserRoleFilter($query)
    {
        $user = Auth::user();

        if (! $user || $user->hasRole('SUPER-ADMIN')) {
            return;
        }

        $actorLevel = (int) ($user->roles()->max('level') ?? 0);
        $userRoleNames = $user->getRoleNames()->toArray();

        // PRD: Semua role hanya dapat dilihat oleh SUPER-ADMIN.
        // User non-SUPER-ADMIN tidak dapat melihat akun dari rolenya sendiri maupun role setara/lebih tinggi.
        $query->whereHas('roles', function ($q) use ($actorLevel, $userRoleNames) {
            $q->where('level', '<', $actorLevel);
            if (! empty($userRoleNames)) {
                $q->whereNotIn('name', $userRoleNames);
            }
        });
    }

    private function applyTextSearchFilter($query)
    {
        if (! empty($this->textSearch)) {
            $likeOp = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $query->where(function ($q) use ($likeOp) {
                foreach (['name', 'username', 'email', 'phone_e164'] as $column) {
                    $q->orWhere($column, $likeOp, "%{$this->textSearch}%");
                }
            });
        }
    }

    private function applyVariableFilter($query)
    {
        foreach ([
            'status_account' => $this->status_account,
        ] as $column => $value) {
            if ($value !== null) {
                $query->where($column, $value);
            }
        }
        if ($this->withTrash) {
            $query->onlyTrashed();
        }
        $activeRole = ! empty($this->filter_role) ? $this->filter_role : $this->f_role;
        if ($activeRole && $activeRole != 'ALL' && empty($this->filter_role)) {
            $query->whereHas('roles', function ($q) use ($activeRole) {
                $q->whereRaw('LOWER(name) = ?', [strtolower($activeRole)]);
            });
            if (strtoupper($activeRole) === 'USER') {
                $query->whereDoesntHave('roles', function ($q) {
                    $q->where('level', '>', 10)->orWhereIn('name', ['SUPER-ADMIN', 'ADMIN', 'MANAGER']);
                });
            }
        }
    }

    // ═══════════════════════════════════════════════════════
    // ACTION METHODS (kept as-is)
    // ═══════════════════════════════════════════════════════

    public function openUserModal($id = null)
    {
        $decryptedId = $id ? decrypt($id) : null;
        if ($decryptedId) {
            $target = User::findOrFail($decryptedId);
            $this->authorize('update', $target);
        } else {
            $this->authorize('create', User::class);
        }

        $this->editingUserId = $decryptedId;
        $this->showUserModal = true;
    }

    public function closeUserModal()
    {
        $this->showUserModal = false;
        $this->editingUserId = null;
    }

    #[On('TriggerWhenClosedModals')]
    public function triggerClose()
    {
        $this->closeUserModal();
        $this->resetPage();
    }

    public function export()
    {
        $actor = Auth::user();
        if (! $actor || (! $actor->hasRole('SUPER-ADMIN') && ! $actor->can('users.view') && ! $actor->can('user.view'))) {
            $this->alertMessage('warning', 'Akses Ditolak', 'Anda tidak memiliki izin untuk melakukan export data user.', 2500);

            return;
        }

        try {
            return Excel::download(
                new UserExport([
                    'role' => $this->filter_role,
                    'selected' => $this->selected,
                ]),
                'users_export_'.now()->format('YmdHis').'.xlsx'
            );
        } catch (\Throwable $e) {
            report($e);
            $this->alertMessage('error', 'Terjadi Kesalahan', config('app.debug') ? 'Gagal mengexport data user: '.$e->getMessage() : 'Gagal mengexport data user.', 4000);
        }
    }

    public function openModalDetail($id)
    {
        $this->dispatch('open-modal', targetId: $id);
    }

    public function openModalAsk($action, string $id)
    {
        try {
            $decryptId = decrypt($id);
        } catch (\Throwable) {
            $this->alertMessageError('Payload Gagal');

            return;
        }
        $user = User::withTrashed()->select('id', 'username')->findOrFail($decryptId);
        $this->alertEvent(
            'warning',
            "Apa Kamu Yakin Melakukan {$action} pada user #{$user->username}?",
            'Data yang telah diubah tidak dapat dikembalikan seperti semula, harap gunakan secara hati hati!',
            'askAction',
            ['action' => $action, 'id' => $id]
        );
    }

    #[On('askAction')]
    public function askAction($data)
    {
        try {
            $decryptId = decrypt($data['id']);
        } catch (\Throwable) {
            $this->alertMessageError('Payload Gagal');

            return;
        }
        if ($data['action'] === 'Reset Password') {
            $this->resetPassword($decryptId);

            return;
        }

        if ($data['action'] === 'Reset 2FA') {
            $this->reset2FA($decryptId);

            return;
        }

        if ($data['action'] === 'Remove Account' || $data['action'] === 'Hapus Permanen' || $data['action'] === 'Hapus Pengguna') {
            $this->delete($decryptId);

            return;
        }

        if ($data['action'] === 'Restore Account' || $data['action'] === 'Pulihkan Akun') {
            $this->restore($decryptId);

            return;
        }

        if ($data['action'] === 'Tangguhkan Akun' || $data['action'] === 'Aktifkan Akun') {
            $this->toggleStatus($decryptId);

            return;
        }

        $this->alertMessage('error', 'Aksi tidak dikenal', 'Aksi yang diminta tidak tersedia.');
    }

    public function toggleStatus(int $id): void
    {
        $user = User::withTrashed()->findOrFail($id);
        $check = Gate::inspect('toggleStatus', $user);

        if ($check->denied()) {
            $this->alertMessage('warning', 'Akses Ditolak', $check->message() ?? 'Anda tidak berwenang mengubah status akun ini.', 2500);

            return;
        }

        $wasActive = (int) ($user->status_account ?? 1) === 1;
        $newStatus = $wasActive ? 0 : 1;

        $user->status_account = $newStatus;
        $user->save();

        if ($newStatus === 0) {
            app(AuthSessionInvalidator::class)->invalidateAllForUser($user);
        }

        UnifiedAuditLogger::record(
            stream: SystemAuditLog::STREAM_IAM,
            action: $newStatus === 0 ? 'user.suspended' : 'user.activated',
            subject: $user,
            oldValues: ['status_account' => $wasActive ? 1 : 0],
            newValues: ['status_account' => $newStatus],
            metadata: [
                'description' => $newStatus === 0
                    ? "Menangguhkan akun @{$user->username} dan mencabut seluruh sesi aktif."
                    : "Mengaktifkan kembali akun @{$user->username}.",
            ],
            module: 'users',
            severity: $newStatus === 0 ? 'warning' : 'info',
        );

        $this->alertMessage(
            'success',
            $newStatus === 0 ? 'Akun Ditangguhkan' : 'Akun Diaktifkan',
            $newStatus === 0
                ? "Akun @{$user->username} berhasil ditangguhkan dan seluruh sesi aktif telah dicabut."
                : "Akun @{$user->username} berhasil diaktifkan kembali.",
            2500
        );
    }

    public function reset2FA($id)
    {
        $user = User::withTrashed()->findOrFail($id);
        $check = Gate::inspect('reset2fa', $user);

        if ($check->denied()) {
            $this->alertMessage('warning', 'Akses Ditolak', $check->message() ?? 'Akses ditolak.', 2500);

            return;
        }
        $user->two_factor_recovery_codes = null;
        $user->two_factor_confirmed_at = null;
        $user->two_factor_secret = null;
        $user->save();

        $this->alertMessage('success', 'Reset 2FA Berhasil', "Reset 2FA telah dilakukan pada user #{$user->username}", 2000);
    }

    public function resetPassword($id)
    {
        $user = User::withTrashed()->findOrFail($id);
        $check = Gate::inspect('resetPassword', $user);

        if ($check->denied()) {
            $this->alertMessage('warning', 'Akses Ditolak', $check->message() ?? 'Akses ditolak.', 2500);

            return;
        }
        $randomPassword = Str::password(16);
        $user->password = bcrypt($randomPassword);
        $user->must_change_password = true;
        $user->remember_token = null;
        $user->save();
        DB::table('sessions')->where('user_id', $user->id)->delete();
        $user->tokens()->delete();

        $this->alertMessage('success', 'Reset Password Berhasil', "Password untuk #{$user->username} telah direset ke sandi acak aman. Pengguna wajib mengganti sandi saat login berikutnya.");
    }

    public function delete($id)
    {
        $target = User::withTrashed()->findOrFail($id);

        $ability = $target->trashed() ? 'forceDelete' : 'delete';
        $check = Gate::inspect($ability, $target);

        if ($check->denied()) {
            $this->alertMessage('warning', 'Akses Ditolak', $check->message() ?? 'Akses ditolak.', 2500);

            return;
        }

        // ACTION
        if ($target->trashed()) {
            $target->roles()->detach();
            $target->permissions()->detach();
            $target->forceDelete();
            $msg = "Hapus Permanen telah dilakukan pada user #{$target->username}";
        } else {
            $target->delete();
            $msg = "Akun #{$target->username} berhasil dipindahkan ke tempat sampah.";
        }

        $this->alertMessage(
            'success',
            'Berhasil',
            $msg,
            2000
        );
    }

    public function restore($id)
    {
        $target = User::onlyTrashed()->findOrFail($id);

        $check = Gate::inspect('restore', $target);

        if ($check->denied()) {
            $this->alertMessage('warning', 'Akses Ditolak', $check->message() ?? 'Akses ditolak.', 2500);

            return;
        }

        $target->restore();

        $this->alertMessage(
            'success',
            'Pulihkan Akun Berhasil',
            "Akun #{$target->username} telah berhasil dipulihkan dari tempat sampah.",
            2000
        );
    }

    // ═══════════════════════════════════════════════════════
    // ROLE MANAGEMENT (KHUSUS SUPER-ADMIN)
    // ═══════════════════════════════════════════════════════

    public function getAllRoleOptionsProperty(): array
    {
        $roles = Role::orderBy('level', 'desc')->get();
        $options = [];
        foreach ($roles as $role) {
            $meta = config("roles.{$role->name}");
            $label = $meta['label'] ?? $role->name;
            $options[$role->name] = $label !== $role->name ? "{$label} ({$role->name}) - Level {$role->level}" : "{$label} - Level {$role->level}";
        }

        return $options;
    }

    public function openChangeRoleModal(string $encryptedId): void
    {
        if (! Auth::user() || ! Auth::user()->hasRole('SUPER-ADMIN')) {
            $this->alertMessage('error', 'Akses Ditolak', 'Hanya SUPER-ADMIN yang memiliki wewenang untuk memberikan atau mengubah role pengguna.');

            return;
        }

        try {
            $id = decrypt($encryptedId);
        } catch (\Throwable $e) {
            $this->alertMessageError('Payload pengguna tidak valid.');

            return;
        }

        $user = User::withTrashed()->findOrFail($id);
        $this->targetUserId = $user->id;
        $this->targetUserName = $user->name;
        $this->targetUserUsername = $user->username;
        $this->targetUserCurrentRole = $user->getRoleNames()->first() ?? 'Belum memiliki role';
        $this->selectedNewRole = $user->getRoleNames()->first() ?? 'USER';
        $this->sudoPassword = '';
        $this->resetErrorBag('sudoPassword');
        $this->showChangeRoleModal = true;
    }

    public function closeChangeRoleModal(): void
    {
        $this->showChangeRoleModal = false;
        $this->targetUserId = null;
        $this->targetUserName = null;
        $this->targetUserUsername = null;
        $this->targetUserCurrentRole = null;
        $this->selectedNewRole = null;
        $this->sudoPassword = '';
        $this->resetErrorBag('sudoPassword');
    }

    public function authorizeBulkAction(string $action, mixed $target): bool|Response
    {
        if (! $target instanceof User) {
            return auth()->check() && auth()->user()->hasAnyRole(['SUPER-ADMIN', 'ADMIN']);
        }

        return match ($action) {
            'reset_password' => Gate::inspect('resetPassword', $target),
            'reset_2fa' => Gate::inspect('reset2fa', $target),
            'force_logout' => Gate::inspect('forceLogout', $target),
            'delete' => Gate::inspect('delete', $target),
            'restore' => Gate::inspect('restore', $target),
            'force_delete' => Gate::inspect('forceDelete', $target),
            default => false,
        };
    }

    public function saveChangeRole(): void
    {
        if (! Auth::user() || ! Auth::user()->hasRole('SUPER-ADMIN')) {
            $this->alertMessage('error', 'Akses Ditolak', 'Hanya SUPER-ADMIN yang memiliki wewenang untuk memberikan atau mengubah role pengguna.');

            return;
        }

        $this->validate([
            'selectedNewRole' => 'required|string|exists:roles,name',
        ], [
            'selectedNewRole.required' => 'Pilih role yang ingin diberikan kepada pengguna.',
            'selectedNewRole.exists' => 'Role yang dipilih tidak terdaftar dalam sistem.',
        ]);

        $user = User::withTrashed()->findOrFail($this->targetUserId);

        // Proteksi: Mencegah SUPER-ADMIN mencabut role SUPER-ADMIN dari akun dirinya sendiri
        if ($user->id === Auth::id() && $this->selectedNewRole !== 'SUPER-ADMIN') {
            $this->alertMessage('warning', 'Tindakan Ditolak', 'Anda tidak dapat mencabut role SUPER-ADMIN dari akun Anda sendiri untuk menghindari terkunci dari sistem.');

            return;
        }

        $oldRole = $user->getRoleNames()->first() ?? 'Belum ada role';
        $newRole = (string) $this->selectedNewRole;

        // NFR-SEC-009: Enforce 10-minute server-side Sudo Mode when assigning or modifying SUPER-ADMIN role
        $touchesSuperAdmin = strtoupper($oldRole) === 'SUPER-ADMIN' || strtoupper($newRole) === 'SUPER-ADMIN';
        if ($touchesSuperAdmin) {
            $sudo = app(SudoModeService::class);
            if (! $sudo->isActive()) {
                if ($this->sudoPassword === '' || ! $sudo->confirm(Auth::user(), $this->sudoPassword)) {
                    $this->addError('sudoPassword', 'Verifikasi kata sandi (Sudo Mode) wajib valid untuk mengubah atau memberikan peran SUPER-ADMIN.');

                    return;
                }
            }
        }

        $check = Gate::inspect('changeRole', [$user, $newRole]);
        if ($check->denied()) {
            $this->alertMessage('warning', 'Akses Ditolak', $check->message() ?? 'Anda tidak berwenang mengubah role pengguna.');

            return;
        }

        // Enforce eksklusif 1 user = 1 role via syncRoles
        $user->syncRoles([$newRole]);

        // Bersihkan cache permission Spatie & UnifiedAuthorizationService
        app(UnifiedAuthorizationService::class)->invalidateCache($user);
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $this->closeChangeRoleModal();

        $this->alertMessage(
            'success',
            'Role Berhasil Diberikan',
            "Role pengguna @{$user->username} berhasil diubah dari '{$oldRole}' menjadi '{$newRole}'."
        );
    }
}
