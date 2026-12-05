<?php

declare(strict_types=1);

namespace App\Livewire\System\Iam;

use App\Extensions\OrganizationScope\OrganizationScopeExtension;
use App\Extensions\OrganizationScope\Services\OrganizationScopeService;
use App\Models\Iam\IamUserScope;
use App\Models\User;
use App\Platform\Audit\SystemAuditLog;
use App\Platform\Audit\UnifiedAuditLogger;
use App\Platform\Iam\UnifiedAuthorizationService;
use App\Platform\UI\Traits\WithCustomPagination;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use App\Platform\UI\Traits\WithTableFilter;
use App\Traits\WithSweetAlert;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

class IamUserScopeManager extends Component
{
    use WithCustomPagination;
    use WithProgressiveDeferredLoad;
    use WithSweetAlert;
    use WithTableFilter;

    #[Locked]
    public ?int $editingScopeId = null;

    public string $userId = '';

    public string $scopeType = IamUserScope::TYPE_ORGANIZATION_UNIT;

    public string $scopeValue = '';

    public string $scopeLabel = '';

    public string $reason = '';

    public bool $isActive = true;

    public string $filter_scope_type = '';

    public string $filter_status = '';

    public string $filter_user_id = '';

    public function mount(): void
    {
        $this->authorizeView();

        $this->bulkModel = IamUserScope::class;
        $this->mountWithProgressiveDeferredLoad();
        $this->mountTableFilter();

        $this->sortColumn = 'created_at';
        $this->sortDirection = 'desc';
        $this->order = 'desc';
    }

    public function loadDataInit(): void
    {
        $this->authorizeView();
        $this->readyToLoad = true;
    }

    protected function canViewScopes(): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }

        if ($user->hasRole('SUPER-ADMIN') || $user->highestRoleLevel() >= (int) config('platform.role_scale.SUPER-ADMIN', 100)) {
            return (bool) config('platform.extensions.organization_scope.enabled', true);
        }

        if (! app(OrganizationScopeExtension::class)->isEnabled($user)) {
            return false;
        }

        return $user->can('iam.scopes.manage')
            || $user->can('iam.scopes.view')
            || $user->can('iam.manage')
            || $user->can('iam.view');
    }

    protected function canManageScopes(): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }

        if (! app(OrganizationScopeExtension::class)->isEnabled($user)) {
            return false;
        }

        return $user->hasRole('SUPER-ADMIN')
            || $user->highestRoleLevel() >= (int) config('platform.role_scale.SUPER-ADMIN', 100)
            || $user->can('iam.scopes.manage')
            || $user->can('iam.manage');
    }

    protected function authorizeView(): void
    {
        if (! $this->canViewScopes()) {
            abort(403, 'Anda tidak memiliki izin untuk melihat data scopes pengguna.');
        }
    }

    protected function authorizeManage(): void
    {
        if (! $this->canManageScopes()) {
            abort(403, 'Anda tidak memiliki izin untuk mengelola data scopes pengguna.');
        }
    }

    public function authorizeBulkAction(string $action, mixed $target): bool
    {
        return $this->canManageScopes();
    }

    public function updated(string $propertyName): void
    {
        $this->updatedWithTableFilter($propertyName);
    }

    public function updatedScopeType(): void
    {
        $this->scopeValue = '';
        $this->scopeLabel = '';
        $this->resetValidation(['scopeType', 'scopeValue']);
        $this->dispatch('reinitSelect2');
    }

    public function updatedOrder(): void
    {
        $this->sortDirection = strtolower((string) $this->order) === 'asc' ? 'asc' : 'desc';
        $this->resetPage();
    }

    protected function filterDefinitions(): array
    {
        return [
            'filter_scope_type' => [
                'field' => 'scope_type',
                'operator' => 'exact',
            ],
            'filter_status' => [
                'type' => 'callback',
                'callback' => static function (Builder $query, mixed $value): void {
                    if ($value === 'active') {
                        $query->where('is_active', true);
                    } elseif ($value === 'inactive') {
                        $query->where('is_active', false);
                    }
                },
            ],
            'filter_user_id' => [
                'type' => 'callback',
                'callback' => static function (Builder $query, mixed $value): void {
                    if (is_numeric($value) && (int) $value > 0) {
                        $query->where('user_id', (int) $value);
                    }
                },
            ],
        ];
    }

    public function filterFields(): array
    {
        return [
            [
                'key' => 'filter_scope_type',
                'label' => 'Tipe Scope',
                'type' => 'select2',
                'options' => 'scopeTypeOptions',
                'optionValue' => 'value',
                'optionLabel' => 'label',
                'placeholder' => 'Semua Tipe Scope',
                'col' => 'col-md-4',
            ],
            [
                'key' => 'filter_status',
                'label' => 'Status',
                'type' => 'select2',
                'options' => 'statusFilterOptions',
                'optionValue' => 'value',
                'optionLabel' => 'label',
                'placeholder' => 'Semua Status',
                'col' => 'col-md-4',
            ],
            [
                'key' => 'filter_user_id',
                'label' => 'Pengguna',
                'type' => 'select2',
                'options' => 'userOptions',
                'optionValue' => 'value',
                'optionLabel' => 'label',
                'placeholder' => 'Semua Pengguna',
                'col' => 'col-md-4',
            ],
        ];
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public function scopeTypeOptions(): array
    {
        $options = [];
        foreach (IamUserScope::allowedScopeTypes() as $value => $label) {
            $options[] = ['value' => $value, 'label' => $label];
        }

        return $options;
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public function statusFilterOptions(): array
    {
        return [
            ['value' => 'active', 'label' => 'Aktif'],
            ['value' => 'inactive', 'label' => 'Nonaktif'],
        ];
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public function userOptions(): array
    {
        return User::query()
            ->select(['id', 'name', 'email'])
            ->orderBy('name')
            ->limit(250)
            ->get()
            ->map(static fn (User $u): array => [
                'value' => (string) $u->id,
                'label' => "{$u->name} ({$u->email})",
            ])
            ->all();
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public function organizationUnitOptions(): array
    {
        return array_map(
            static fn (array $item): array => [
                'value' => $item['value'],
                'label' => $item['label'],
            ],
            app(OrganizationScopeService::class)->buildScopeSelectOptions(onlyActive: true)
        );
    }

    public function search(): Builder
    {
        $query = IamUserScope::query()
            ->with(['user:id,name,email', 'grantedBy:id,name']);

        if ($this->withTrash) {
            $query->onlyTrashed();
        }

        $search = trim((string) $this->textSearch);
        if ($search !== '') {
            $likeOp = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $term = "%{$search}%";

            $query->where(function (Builder $q) use ($likeOp, $term): void {
                $q->whereHas('user', static function (Builder $uq) use ($likeOp, $term): void {
                    $uq->where('name', $likeOp, $term)
                        ->orWhere('email', $likeOp, $term);
                })
                    ->orWhere('scope_type', $likeOp, $term)
                    ->orWhere('scope_value', $likeOp, $term)
                    ->orWhere('scope_label', $likeOp, $term);
            });
        }

        $this->applyFilters($query);

        $allowedSorts = ['id', 'scope_type', 'scope_value', 'is_active', 'created_at'];
        $sortCol = in_array($this->sortColumn, $allowedSorts, true) ? $this->sortColumn : 'created_at';
        $sortDir = strtolower((string) $this->sortDirection) === 'asc' ? 'asc' : 'desc';

        return $query->orderBy($sortCol, $sortDir);
    }

    public function prepareCreate(): void
    {
        $this->authorizeManage();
        $this->resetForm();
        $this->dispatch('reinitSelect2');
    }

    public function editScope(int $id): void
    {
        $this->authorizeManage();

        $scope = IamUserScope::query()->findOrFail($id);

        $this->editingScopeId = (int) $scope->id;
        $this->userId = (string) $scope->user_id;
        $this->scopeType = (string) $scope->scope_type;
        $this->scopeValue = (string) $scope->scope_value;
        $this->scopeLabel = (string) ($scope->scope_label ?? '');
        $this->reason = (string) ($scope->reason ?? '');
        $this->isActive = (bool) $scope->is_active;

        $this->resetValidation();
        $this->dispatch('reinitSelect2');
        $this->dispatch('open-scope-modal');
    }

    public function saveScope(): void
    {
        $this->authorizeManage();

        $this->scopeType = trim($this->scopeType);
        $this->scopeValue = trim($this->scopeValue);
        $this->scopeLabel = trim($this->scopeLabel);
        $this->reason = trim($this->reason);

        $allowedTypes = array_keys(IamUserScope::allowedScopeTypes());

        $this->validate([
            'userId' => ['required', 'integer', 'exists:users,id'],
            'scopeType' => ['required', 'string', 'max:50', Rule::in($allowedTypes)],
            'scopeValue' => ['required', 'string', 'max:255'],
            'scopeLabel' => ['nullable', 'string', 'max:255'],
            'reason' => ['nullable', 'string', 'max:500'],
            'isActive' => ['boolean'],
        ], [
            'userId.required' => 'Pengguna wajib dipilih.',
            'userId.exists' => 'Pengguna tidak ditemukan.',
            'scopeType.required' => 'Tipe scope wajib dipilih.',
            'scopeType.in' => 'Tipe scope tidak valid atau tidak diizinkan.',
            'scopeValue.required' => 'Nilai scope wajib diisi.',
        ]);

        $user = User::query()->findOrFail((int) $this->userId);
        $resolvedValue = $this->scopeValue;
        $resolvedLabel = $this->scopeLabel !== '' ? $this->scopeLabel : null;
        $metadata = null;

        if ($this->scopeType === IamUserScope::TYPE_ORGANIZATION_UNIT) {
            $unit = app(OrganizationScopeService::class)->findActiveUnit($this->scopeValue);
            if (! $unit) {
                throw ValidationException::withMessages([
                    'scopeValue' => 'Unit organisasi tidak ditemukan atau sedang nonaktif.',
                ]);
            }

            $resolvedValue = (string) $unit->code;
            $resolvedLabel = $resolvedLabel ?? (string) $unit->name;
            $metadata = [
                'organization_unit_id' => (int) $unit->id,
                'organization_unit_code' => (string) $unit->code,
            ];
        }

        $existingQuery = IamUserScope::withTrashed()
            ->where('user_id', $user->id)
            ->where('scope_type', $this->scopeType)
            ->where('scope_value', $resolvedValue);

        if ($this->editingScopeId !== null) {
            $existingQuery->where('id', '!=', $this->editingScopeId);
        }

        $duplicate = $existingQuery->first();

        if ($duplicate && ! $duplicate->trashed()) {
            $this->addError('scopeValue', 'Data scope tersebut sudah ada untuk pengguna ini.');
            $this->dispatch('sweet-alert', icon: 'error', title: 'Gagal', text: 'Data scope tersebut sudah ada untuk user ini.');

            return;
        }

        $payload = [
            'user_id' => (int) $user->id,
            'scope_type' => $this->scopeType,
            'scope_value' => $resolvedValue,
            'scope_label' => $resolvedLabel,
            'is_active' => $this->isActive,
            'granted_by' => auth()->id(),
            'reason' => $this->reason !== '' ? $this->reason : null,
            'metadata' => $metadata,
        ];

        $isEdit = $this->editingScopeId !== null;

        if ($isEdit) {
            $scope = IamUserScope::query()->findOrFail($this->editingScopeId);
            $oldUserId = (int) $scope->user_id;
            $scope->update($payload);

            if ($oldUserId !== (int) $user->id) {
                app(OrganizationScopeService::class)->invalidateUser($oldUserId);
            }
        } elseif ($duplicate && $duplicate->trashed()) {
            $duplicate->restore();
            $duplicate->update($payload);
            $scope = $duplicate;
        } else {
            $scope = IamUserScope::query()->create($payload);
        }

        app(OrganizationScopeService::class)->invalidateUser($user);
        app(UnifiedAuthorizationService::class)->invalidateCache($user);

        UnifiedAuditLogger::record(
            stream: SystemAuditLog::STREAM_IAM,
            action: $isEdit ? 'data_scope.updated' : 'data_scope.granted',
            subject: $user,
            metadata: [
                'scope_id' => $scope->id,
                'scope_type' => $scope->scope_type,
                'scope_value' => $scope->scope_value,
                'description' => "Menetapkan batasan akses (scope) {$scope->scope_type} = {$scope->scope_value}",
            ],
            module: 'iam',
        );

        $this->resetForm();
        $this->dispatch('sweet-alert', icon: 'success', title: 'Berhasil', text: 'Data scope berhasil disimpan.');
        $this->dispatch('close-modal', modal: '#modalAddScope');
        $this->dispatch('close-scope-modal');
        $this->dispatch('reinitSelect2');
    }

    public function toggleActive(int $id): void
    {
        $this->authorizeManage();
        $this->resetValidation();

        $scope = IamUserScope::with('user')->findOrFail($id);
        $scope->update(['is_active' => ! $scope->is_active]);

        if ($scope->user) {
            app(OrganizationScopeService::class)->invalidateUser($scope->user);
            app(UnifiedAuthorizationService::class)->invalidateCache($scope->user);
        }

        $label = $scope->is_active ? 'diaktifkan' : 'dinonaktifkan';
        $this->alertMessage('success', 'Status Scope Diperbarui', "Scope {$scope->scope_value} telah {$label}.");
    }

    public function removeScope(int $id): void
    {
        $this->authorizeManage();
        $this->resetValidation();

        $scope = IamUserScope::withTrashed()->with('user')->findOrFail($id);
        $targetUser = $scope->user;
        $scopeType = $scope->scope_type;
        $scopeValue = $scope->scope_value;

        if ($scope->trashed()) {
            $scope->forceDelete();
        } else {
            $scope->delete();
        }

        if ($targetUser) {
            app(OrganizationScopeService::class)->invalidateUser($targetUser);
            app(UnifiedAuthorizationService::class)->invalidateCache($targetUser);
        }

        UnifiedAuditLogger::record(
            stream: SystemAuditLog::STREAM_IAM,
            action: 'data_scope.revoked',
            subject: $targetUser,
            metadata: [
                'scope_type' => $scopeType,
                'scope_value' => $scopeValue,
                'description' => "Mencabut batasan akses {$scopeType} = {$scopeValue}",
            ],
            module: 'iam',
            severity: 'warning',
        );

        $this->dispatch('sweet-alert', icon: 'success', title: 'Berhasil', text: 'Data scope berhasil dicabut.');
    }

    public function restoreScope(int $id): void
    {
        $this->authorizeManage();
        $this->resetValidation();

        $scope = IamUserScope::onlyTrashed()->with('user')->findOrFail($id);
        $scope->restore();

        if ($scope->user) {
            app(OrganizationScopeService::class)->invalidateUser($scope->user);
            app(UnifiedAuthorizationService::class)->invalidateCache($scope->user);
        }

        $this->alertMessage('success', 'Scope Dipulihkan', "Data scope {$scope->scope_value} berhasil dipulihkan.");
    }

    public function resetForm(): void
    {
        $this->reset(['editingScopeId', 'userId', 'scopeValue', 'scopeLabel', 'reason']);
        $this->scopeType = IamUserScope::TYPE_ORGANIZATION_UNIT;
        $this->isActive = true;
        $this->resetValidation();
    }

    public function render()
    {
        $this->authorizeView();

        $stats = [
            'total' => 0,
            'active' => 0,
            'org_units' => 0,
            'scoped_users' => 0,
        ];

        $data = null;

        if ($this->readyToLoad && Schema::hasTable('iam_user_scopes')) {
            $data = $this->search()->paginate((int) ($this->perPage ?: 10));
            $this->totalData = $data->total();

            $agg = IamUserScope::query()
                ->selectRaw('COUNT(*) as total_cnt')
                ->selectRaw('SUM(CASE WHEN is_active THEN 1 ELSE 0 END) as active_cnt')
                ->selectRaw('SUM(CASE WHEN scope_type = ? THEN 1 ELSE 0 END) as org_cnt', [IamUserScope::TYPE_ORGANIZATION_UNIT])
                ->selectRaw('COUNT(DISTINCT user_id) as users_cnt')
                ->first();

            $stats = [
                'total' => (int) ($agg->total_cnt ?? 0),
                'active' => (int) ($agg->active_cnt ?? 0),
                'org_units' => (int) ($agg->org_cnt ?? 0),
                'scoped_users' => (int) ($agg->users_cnt ?? 0),
            ];
        }

        return view('livewire.system.iam.iam-user-scope-manager', [
            'data' => $data,
            'stats' => $stats,
            'canManage' => $this->canManageScopes(),
            'scopeTypeLabels' => IamUserScope::allowedScopeTypes(),
        ])->layout('layouts.base')->layoutData(['title' => 'IAM Center — Data Scopes']);
    }
}
