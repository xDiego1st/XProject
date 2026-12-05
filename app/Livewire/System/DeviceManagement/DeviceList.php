<?php

declare(strict_types=1);

namespace App\Livewire\System\DeviceManagement;

use App\Models\System\Session;
use App\Models\User;
use App\Platform\UI\Traits\WithCustomPagination;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use App\Platform\UI\Traits\WithTableFilter;
use App\Policies\SecurityCenterPolicy;
use App\Services\System\SecurityCenterService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\On;
use Livewire\Component;

class DeviceList extends Component
{
    use WithCustomPagination;
    use WithProgressiveDeferredLoad;
    use WithTableFilter;

    public string $filter_ip = '';

    public string $filter_user = '';

    protected $listeners = [
        'reloadTable' => '$refresh',
    ];

    public function mount(): void
    {
        abort_unless(auth()->check(), 403);

        $this->mountWithProgressiveDeferredLoad();
        $this->bulkModel = Session::class;
        $this->sortColumn = 'last_activity';
        $this->sortDirection = 'desc';
    }

    protected function canManageAllSessions(): bool
    {
        $user = auth()->user();
        if (! $user instanceof User) {
            return false;
        }

        return $user->hasRole('SUPER-ADMIN')
            || $user->can('security.sessions.manage')
            || $user->can('security.center.view')
            || $user->can('security.center.manage');
    }

    protected function filterDefinitions(): array
    {
        return [
            'filter_ip' => ['field' => 'ip_address', 'operator' => 'like'],
            'filter_user' => [
                'type' => 'relation',
                'relation' => 'user',
                'field' => 'name',
                'operator' => 'like',
            ],
        ];
    }

    public function filterFields(): array
    {
        $fields = [
            [
                'key' => 'filter_ip',
                'label' => 'IP Address',
                'type' => 'text',
                'placeholder' => 'Search IP...',
                'col' => 'col-md-3 col-sm-6',
            ],
        ];

        if ($this->canManageAllSessions()) {
            $fields[] = [
                'key' => 'filter_user',
                'label' => 'User Name',
                'type' => 'text',
                'placeholder' => 'Search User...',
                'col' => 'col-md-3 col-sm-6',
            ];
        }

        return $fields;
    }

    protected function filterableProperties(): array
    {
        return [
            'filter_ip',
            'filter_user',
            'textSearch',
        ];
    }

    public function updated(string $propertyName): void
    {
        $this->updatedWithTableFilter($propertyName);
    }

    public function search()
    {
        $query = Session::with('user')->whereNotNull('user_id');

        if (! $this->canManageAllSessions()) {
            $query->where('user_id', auth()->id());
        }

        if (! empty($this->textSearch)) {
            $likeOp = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $query->where(function ($q) use ($likeOp): void {
                $q
                    ->where('ip_address', $likeOp, '%'.$this->textSearch.'%')
                    ->orWhere('user_agent', $likeOp, '%'.$this->textSearch.'%')
                    ->orWhereHas('user', function ($uq) use ($likeOp): void {
                        $uq->where('name', $likeOp, '%'.$this->textSearch.'%');
                    });
            });
        }

        $this->applyFilters($query);

        $query->orderBy($this->sortColumn ?: 'last_activity', $this->sortDirection ?: 'desc');

        return $query;
    }

    public function bulkButton(): void
    {
        $actor = auth()->user();
        abort_unless($actor instanceof User, 403);

        if (! $this->hasBulkSelection()) {
            $this->alertMessage('warning', 'Pilih Sesi Terlebih Dahulu', 'Silakan pilih minimal satu sesi perangkat.');

            return;
        }

        if ($this->bulkAction === 'delete') {
            $sessions = $this->resolveSelectedSessions();
            foreach ($sessions as $session) {
                if ($session->user_id !== null) {
                    $this->authorizeSessionTermination($actor, (int) $session->user_id);
                }
            }

            $count = $this->effectiveSelectedCount();
            $this->confirm('executeBulkDeleteSessions', [], [
                'title' => 'Force Logout '.$count.' Sesi Terpilih?',
                'text' => 'Seluruh sesi yang dipilih akan diputus dan pengguna akan langsung dikeluarkan dari sistem.',
                'icon' => 'warning',
                'confirmButtonText' => 'Ya, Logout Terpilih',
            ]);
        }
    }

    #[On('executeBulkDeleteSessions')]
    public function executeBulkDeleteSessions(): void
    {
        $actor = auth()->user();
        abort_unless($actor instanceof User, 403);

        if (! $this->hasBulkSelection()) {
            return;
        }

        $sessions = $this->resolveSelectedSessions();

        // Fail-closed authorization check across all targets before terminating any session
        foreach ($sessions as $session) {
            if ($session->user_id === null) {
                if (! $actor->hasRole('SUPER-ADMIN')) {
                    $this->authorize('manageSessions', SecurityCenterPolicy::class);
                }

                continue;
            }

            $this->authorizeSessionTermination($actor, (int) $session->user_id);
        }

        $service = app(SecurityCenterService::class);
        $count = 0;

        foreach ($sessions as $session) {
            if ($session->user_id !== null && $service->terminateSessionForActor($actor, (int) $session->user_id, (string) $session->id)) {
                $count++;
            }
        }

        $this->resetSelect();
        $this->alertMessage('success', 'Berhasil', $count.' sesi perangkat berhasil di-force logout.');
        $this->dispatch('reloadSummary');
    }

    public function confirmForceLogout(string $sessionId): void
    {
        $actor = auth()->user();
        abort_unless($actor instanceof User, 403);

        if (Schema::hasTable('sessions')) {
            $session = DB::table('sessions')->where('id', $sessionId)->first(['id', 'user_id']);
            if ($session && $session->user_id !== null) {
                $this->authorizeSessionTermination($actor, (int) $session->user_id);
            }
        }

        $isCurrent = ($sessionId === session()->getId());
        $warningText = $isCurrent
            ? 'PERINGATAN: Ini adalah sesi Anda saat ini. Jika di-logout, Anda akan langsung terlempar keluar dari aplikasi!'
            : 'Pengguna pada perangkat ini akan langsung terkeluar (logout) dari sistem.';

        $this->confirm('executeForceLogout', ['sessionId' => $sessionId], [
            'title' => 'Force Logout Sesi?',
            'text' => $warningText,
            'icon' => 'warning',
            'confirmButtonText' => 'Ya, Logout Perangkat',
        ]);
    }

    #[On('executeForceLogout')]
    public function executeForceLogout(mixed $payload): void
    {
        $actor = auth()->user();
        abort_unless($actor instanceof User, 403);

        $sessionId = is_array($payload) ? ($payload['sessionId'] ?? $payload['session_id'] ?? null) : $payload;
        if (! is_string($sessionId) || $sessionId === '') {
            return;
        }

        $payloadUserId = is_array($payload) && isset($payload['user_id']) ? (int) $payload['user_id'] : null;
        $session = Schema::hasTable('sessions')
            ? DB::table('sessions')->where('id', $sessionId)->first(['id', 'user_id'])
            : null;

        if ($session && $session->user_id !== null) {
            $targetUserId = (int) $session->user_id;
        } elseif ($payloadUserId !== null) {
            $targetUserId = $payloadUserId;
        } else {
            $targetUserId = (int) $actor->id;
        }

        $this->authorizeSessionTermination($actor, $targetUserId);
        app(SecurityCenterService::class)->terminateSessionForActor($actor, $targetUserId, $sessionId);

        $this->alertMessage('success', 'Berhasil', 'Sesi perangkat berhasil di-force logout.');
        $this->dispatch('reloadSummary');
    }

    public function forceLogout(string $sessionId): void
    {
        $this->confirmForceLogout($sessionId);
    }

    /**
     * @return Collection<int, Session>
     */
    protected function resolveSelectedSessions()
    {
        if ($this->selectAllMatching) {
            return (clone $this->search())
                ->when($this->excludedIds !== [], fn ($q) => $q->whereNotIn('id', $this->excludedIds))
                ->get(['id', 'user_id']);
        }

        $ids = array_values(array_filter(array_map('strval', (array) $this->selected)));
        if ($ids === []) {
            return collect();
        }

        return Session::whereIn('id', $ids)->get(['id', 'user_id']);
    }

    /**
     * Enforce ownership for personal sessions and Policy + Role Hierarchy for other users' sessions.
     *
     * @throws AuthorizationException
     */
    protected function authorizeSessionTermination(User $actor, int $targetUserId): void
    {
        if ($targetUserId === (int) $actor->id) {
            return;
        }

        $this->authorize('manageSessions', SecurityCenterPolicy::class);

        if (! $actor->hasRole('SUPER-ADMIN')) {
            $targetUser = User::with('roles')->find($targetUserId);
            if ($targetUser instanceof User && ($targetUser->hasRole('SUPER-ADMIN') || $targetUser->highestRoleLevel() >= $actor->highestRoleLevel())) {
                throw new AuthorizationException('Dilarang menghentikan sesi milik pengguna dengan level otoritas lebih tinggi atau setara.');
            }
        }
    }

    public function authorizeBulkAction(string $action, mixed $target): bool
    {
        $actor = auth()->user();
        if (! $actor instanceof User) {
            return false;
        }

        if ($target instanceof Session) {
            try {
                $this->authorizeSessionTermination($actor, (int) ($target->user_id ?? 0));

                return true;
            } catch (AuthorizationException) {
                return false;
            }
        }

        return $actor->can('manageSessions', SecurityCenterPolicy::class);
    }

    public function render()
    {
        if (! $this->readyToLoad) {
            return view('livewire.system.device-management.device-list', [
                'data' => new LengthAwarePaginator([], 0, (int) ($this->perPage ?: 10)),
            ]);
        }

        $data = Schema::hasTable('sessions')
            ? $this->search()->paginate((int) ($this->perPage ?: 10), ['*'], 'page')
            : new LengthAwarePaginator([], 0, (int) ($this->perPage ?: 10));

        $this->totalAllData = $data->total();
        $this->totalData = $data->total();

        return view('livewire.system.device-management.device-list', [
            'data' => $data,
        ]);
    }
}
