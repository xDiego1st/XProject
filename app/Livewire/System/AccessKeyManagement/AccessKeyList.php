<?php

declare(strict_types=1);

namespace App\Livewire\System\AccessKeyManagement;

use App\Models\User;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use App\Policies\PersonalAccessTokenPolicy;
use App\Services\System\AccessKeyService;
use App\Traits\WithCustomPagination;
use App\Traits\WithSweetAlert;
use App\Traits\WithTableFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;
use Livewire\Attributes\Locked;
use Livewire\Component;

class AccessKeyList extends Component
{
    use WithCustomPagination;
    use WithProgressiveDeferredLoad;
    use WithSweetAlert;
    use WithTableFilter;

    public string $filter_name = '';

    public string $filter_scope = '';

    // Create / Edit Modal state
    public bool $showCreateModal = false;

    public bool $showEditModal = false;

    public bool $showInspectModal = false;

    #[Locked]
    public int|string|null $editingTokenId = null;

    public string $newTokenName = '';

    /** @var array<int, string> */
    public array $newTokenAbilities = ['read'];

    public string $newTokenExpiresAt = '';

    public string $editTokenName = '';

    /** @var array<int, string> */
    public array $editTokenAbilities = ['read'];

    public string $editTokenExpiresAt = '';

    /** @var array<string, mixed>|null */
    public ?array $inspectedToken = null;

    public ?string $plainTextToken = null;

    protected $listeners = [
        'reloadTable' => '$refresh',
    ];

    public function boot(): void
    {
        if (Gate::getPolicyFor(PersonalAccessToken::class) === null) {
            Gate::policy(PersonalAccessToken::class, PersonalAccessTokenPolicy::class);
        }
    }

    public function mount(): void
    {
        $user = $this->currentUserOrAbort();
        Gate::forUser($user)->authorize('viewAny', PersonalAccessToken::class);

        $this->bulkModel = PersonalAccessToken::class;
        $this->mountTableFilter();
        $this->mountWithProgressiveDeferredLoad();
    }

    protected function filterDefinitions(): array
    {
        return [
            'filter_name' => ['field' => 'name', 'operator' => 'like'],
            'filter_scope' => ['field' => 'abilities', 'operator' => 'like'],
        ];
    }

    public function filterFields(): array
    {
        return [
            [
                'key' => 'filter_name',
                'label' => 'Token Name',
                'type' => 'text',
                'placeholder' => 'Search Token Name...',
                'col' => 'col-md-4 col-sm-6',
            ],
            [
                'key' => 'filter_scope',
                'label' => 'Ability Scope',
                'type' => 'select2',
                'options' => $this->scopeFilterOptions(),
                'col' => 'col-md-4 col-sm-6',
            ],
        ];
    }

    protected function filterableProperties(): array
    {
        return [
            'filter_name',
            'filter_scope',
            'textSearch',
        ];
    }

    public function updated(string $propertyName): void
    {
        $this->updatedWithTableFilter($propertyName);
    }

    public function search(): Builder
    {
        $user = $this->currentUserOrAbort();
        $query = PersonalAccessToken::query()->with('tokenable');

        if (! $this->canManageAllTokens($user)) {
            $query->where('tokenable_id', $user->id)
                ->where('tokenable_type', $user->getMorphClass());
        }

        if ($this->textSearch) {
            $likeOp = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $query->where('name', $likeOp, '%'.$this->textSearch.'%');
        }

        $this->applyFilters($query);
        $query->orderBy($this->sortColumn, $this->order === 'asc' ? 'asc' : 'desc');

        return $query;
    }

    public function openCreateModal(): void
    {
        $user = $this->currentUserOrAbort();
        Gate::forUser($user)->authorize('create', PersonalAccessToken::class);

        $this->newTokenName = '';
        $this->newTokenAbilities = ['read'];
        $this->newTokenExpiresAt = '';
        $this->showCreateModal = true;
        $this->dispatch('select2:sync-values');
    }

    public function createToken(): void
    {
        $user = $this->currentUserOrAbort();
        Gate::forUser($user)->authorize('create', PersonalAccessToken::class);

        $this->validate([
            'newTokenName' => 'required|string|min:2|max:255',
            'newTokenAbilities' => 'required|array|min:1',
            'newTokenAbilities.*' => 'required|string|max:64',
            'newTokenExpiresAt' => 'nullable|date|after:now',
        ], [
            'newTokenName.required' => 'Nama token wajib diisi.',
            'newTokenAbilities.required' => 'Pilih minimal satu scope ability.',
            'newTokenExpiresAt.after' => 'Tanggal kedaluwarsa harus di masa mendatang.',
        ]);

        $expiresAt = $this->newTokenExpiresAt !== '' ? Carbon::parse($this->newTokenExpiresAt) : null;

        $token = app(AccessKeyService::class)->generateToken(
            $user,
            $this->newTokenName,
            $this->newTokenAbilities,
            $expiresAt,
            $user
        );

        $this->plainTextToken = $token->plainTextToken;
        $this->showCreateModal = false;
        $this->newTokenName = '';
        $this->newTokenAbilities = ['read'];
        $this->newTokenExpiresAt = '';
        $this->dispatch('reloadTable');
        $this->alertMessageSuccess('API token berhasil dibuat.');
    }

    public function inspectToken(int|string $tokenId): void
    {
        $user = $this->currentUserOrAbort();
        $token = PersonalAccessToken::with('tokenable')->findOrFail($tokenId);
        Gate::forUser($user)->authorize('view', $token);

        $this->inspectedToken = [
            'id' => $token->id,
            'name' => $token->name,
            'owner' => $token->tokenable?->name ?? ('User #'.$token->tokenable_id),
            'abilities' => is_array($token->abilities) ? $token->abilities : [],
            'last_used_at' => $token->last_used_at?->format('Y-m-d H:i') ?? 'Never',
            'expires_at' => $token->expires_at?->format('Y-m-d H:i') ?? 'Never',
            'created_at' => $token->created_at?->format('Y-m-d H:i') ?? '-',
        ];
        $this->showInspectModal = true;
    }

    public function editToken(int|string $tokenId): void
    {
        $user = $this->currentUserOrAbort();
        $token = PersonalAccessToken::findOrFail($tokenId);
        Gate::forUser($user)->authorize('update', $token);

        $this->editingTokenId = $token->id;
        $this->editTokenName = (string) $token->name;
        $this->editTokenAbilities = is_array($token->abilities) && $token->abilities !== [] ? $token->abilities : ['read'];
        $this->editTokenExpiresAt = $token->expires_at ? $token->expires_at->format('Y-m-d') : '';
        $this->showEditModal = true;
        $this->dispatch('select2:sync-values');
    }

    public function updateToken(): void
    {
        $user = $this->currentUserOrAbort();

        if (! $this->editingTokenId) {
            abort(404, 'Token tidak ditemukan.');
        }

        $token = PersonalAccessToken::findOrFail($this->editingTokenId);
        Gate::forUser($user)->authorize('update', $token);

        $this->validate([
            'editTokenName' => 'required|string|min:2|max:255',
            'editTokenAbilities' => 'required|array|min:1',
            'editTokenAbilities.*' => 'required|string|max:64',
            'editTokenExpiresAt' => 'nullable|date|after:now',
        ]);

        $expiresAt = $this->editTokenExpiresAt !== '' ? Carbon::parse($this->editTokenExpiresAt) : null;

        try {
            app(AccessKeyService::class)->updateToken(
                $token->id,
                $user,
                $this->editTokenName,
                $this->editTokenAbilities,
                $expiresAt
            );
        } catch (ValidationException $e) {
            $errors = $e->errors();
            if (isset($errors['newTokenAbilities'])) {
                $errors['editTokenAbilities'] = $errors['newTokenAbilities'];
                unset($errors['newTokenAbilities']);
            }
            if (isset($errors['newTokenExpiresAt'])) {
                $errors['editTokenExpiresAt'] = $errors['newTokenExpiresAt'];
                unset($errors['newTokenExpiresAt']);
            }
            throw ValidationException::withMessages($errors);
        }

        $this->showEditModal = false;
        $this->editingTokenId = null;
        $this->dispatch('reloadTable');
        $this->alertMessageSuccess('API token berhasil diperbarui.');
    }

    public function revokeToken(int|string $tokenId): void
    {
        $user = $this->currentUserOrAbort();
        $token = PersonalAccessToken::findOrFail($tokenId);

        Gate::forUser($user)->authorize('delete', $token);

        app(AccessKeyService::class)->revokeToken($token->id, $user);

        $this->resetSelect();
        $this->dispatch('reloadTable');
        $this->alertMessageSuccess('API token berhasil dicabut.');
    }

    public function authorizeBulkAction(string $action, mixed $target): bool
    {
        $user = auth()->user();
        if (! $user instanceof User) {
            return false;
        }

        if ($target instanceof PersonalAccessToken) {
            return Gate::forUser($user)->allows('delete', $target);
        }

        return $this->canManageAllTokens($user);
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public function getAbilityOptionsProperty(): array
    {
        $user = auth()->user();
        $abilities = app(AccessKeyService::class)->availableAbilities($user instanceof User ? $user : null);

        $options = [];
        foreach ($abilities as $value => $label) {
            $options[] = [
                'value' => $value,
                'label' => $label,
            ];
        }

        return $options;
    }

    public function render()
    {
        $user = auth()->user();
        $data = null;

        if ($this->readyToLoad) {
            $data = $this->search()->paginate((int) $this->perPage, ['*'], 'page');
            $this->totalData = $data->total();
        }

        return view('livewire.system.access-key-management.access-key-list', [
            'data' => $data,
            'abilityOptions' => $this->abilityOptions,
            'canManageAll' => $user instanceof User && $this->canManageAllTokens($user),
        ])->layout('layouts.base')->layoutData(['title' => 'Access Key Management']);
    }

    protected function currentUserOrAbort(): User
    {
        $user = auth()->user();
        if (! $user instanceof User) {
            abort(403, 'Unauthorized.');
        }

        return $user;
    }

    protected function canManageAllTokens(User $user): bool
    {
        return Gate::forUser($user)->allows('canManageAll', PersonalAccessToken::class)
            || $user->hasRole('SUPER-ADMIN')
            || $user->highestRoleLevel() >= (int) config('platform.role_scale.SUPER-ADMIN', 100)
            || $user->can('access-keys.manage');
    }

    /**
     * @return array<string, string>
     */
    protected function scopeFilterOptions(): array
    {
        $options = ['' => 'All Scopes'];
        foreach (AccessKeyService::SCOPED_ABILITIES as $key => $label) {
            $options[$key] = $label;
        }

        return $options;
    }
}
