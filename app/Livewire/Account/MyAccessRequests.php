<?php

declare(strict_types=1);

namespace App\Livewire\Account;

use App\Models\Iam\IamAccessRequest;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Platform\Audit\SystemAuditLog;
use App\Platform\Audit\UnifiedAuditLogger;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use App\Traits\WithCustomPagination;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

class MyAccessRequests extends Component
{
    use WithCustomPagination;
    use WithProgressiveDeferredLoad;

    public string $statusFilter = '';

    public bool $showCreateModal = false;

    public string $requestType = 'permission';

    /** @var array<int, string> */
    public array $selectedTargets = [];

    public string $selectedRoleTarget = '';

    public string $requestedDuration = '7d';

    public string $priority = 'normal';

    public string $businessJustification = '';

    public function mount(): void
    {
        if (! Auth::check()) {
            abort(403);
        }

        $this->mountWithProgressiveDeferredLoad();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedRequestType(): void
    {
        $this->selectedTargets = [];
        $this->selectedRoleTarget = '';
        $this->resetValidation(['selectedTargets', 'selectedRoleTarget']);
    }

    public function openCreateModal(): void
    {
        $this->reset([
            'selectedTargets',
            'selectedRoleTarget',
            'businessJustification',
        ]);
        $this->requestType = 'permission';
        $this->requestedDuration = '7d';
        $this->priority = 'normal';
        $this->resetValidation();
        $this->showCreateModal = true;
    }

    public function closeCreateModal(): void
    {
        $this->showCreateModal = false;
        $this->resetValidation();
    }

    public function submitRequest(): void
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            abort(403);
        }

        if (! Schema::hasTable('iam_access_requests')) {
            $this->dispatch('sweet-alert', icon: 'error', title: 'Tidak Tersedia', text: 'Tabel pengajuan akses belum siap.');

            return;
        }

        $this->validate([
            'requestType' => ['required', 'in:permission,role'],
            'requestedDuration' => ['required', 'in:24h,7d,30d,90d,permanent'],
            'priority' => ['required', 'in:low,normal,high'],
            'businessJustification' => ['required', 'string', 'min:10', 'max:1000'],
            'selectedTargets' => ['required_if:requestType,permission', 'array'],
            'selectedTargets.*' => ['string', 'exists:permissions,name'],
            'selectedRoleTarget' => ['required_if:requestType,role', 'nullable', 'string', 'exists:roles,name'],
        ], [
            'businessJustification.required' => 'Alasan kebutuhan bisnis wajib diisi.',
            'businessJustification.min' => 'Alasan kebutuhan bisnis minimal 10 karakter.',
            'selectedTargets.required_if' => 'Pilih minimal satu izin (permission) yang diajukan.',
            'selectedRoleTarget.required_if' => 'Pilih peran (role) yang ingin diajukan.',
        ]);

        $targets = $this->requestType === 'role'
            ? [trim($this->selectedRoleTarget)]
            : array_values(array_unique(array_filter(array_map('trim', $this->selectedTargets))));

        if ($targets === []) {
            $this->addError('selectedTargets', 'Target hak akses tidak boleh kosong.');

            return;
        }

        // Guardrails: never allow self-requesting SUPER-ADMIN or restricted TTD permissions for basic USER
        if ($this->requestType === 'role') {
            foreach ($targets as $roleName) {
                if (strtoupper($roleName) === 'SUPER-ADMIN') {
                    $this->addError('selectedRoleTarget', 'Peran SUPER-ADMIN tidak dapat diajukan melalui portal self-service.');

                    return;
                }
            }
        } else {
            foreach ($targets as $permName) {
                if ($user->hasRole('USER') && ! $user->isAdministrativeUser() && str_starts_with($permName, 'signature.')) {
                    $this->addError('selectedTargets', 'Izin tanda tangan digital (signature.*) hanya tersedia untuk role administratif.');

                    return;
                }
            }
        }

        $expiresAt = $this->resolveExpiresAt($this->requestedDuration);
        $primaryTarget = $targets[0];

        $accessRequest = IamAccessRequest::create([
            'requester_id' => $user->id,
            'request_type' => $this->requestType,
            'target_type' => $this->requestType,
            'target_name' => $primaryTarget,
            'reason' => trim($this->businessJustification),
            'business_justification' => trim($this->businessJustification),
            'requested_duration' => $this->requestedDuration,
            'requested_expires_at' => $expiresAt,
            'priority' => $this->priority,
            'status' => 'submitted',
            'metadata' => [
                'targets' => $targets,
                'source' => 'self_service_portal',
            ],
        ]);

        UnifiedAuditLogger::record(
            stream: SystemAuditLog::STREAM_IAM,
            action: 'access_request.submitted',
            subject: $accessRequest,
            newValues: [
                'request_type' => $this->requestType,
                'targets' => $targets,
                'duration' => $this->requestedDuration,
                'priority' => $this->priority,
            ],
            metadata: [
                'description' => "Pengguna @{$user->username} mengajukan permohonan akses #{$accessRequest->id} (".implode(', ', $targets).').',
            ],
            module: 'iam',
        );

        $this->closeCreateModal();
        $this->dispatch('sweet-alert', icon: 'success', title: 'Pengajuan Terkirim', text: 'Permohonan hak akses Anda telah dikirim untuk ditinjau oleh Administrator.');
    }

    public function cancelRequest(int $requestId): void
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            abort(403);
        }

        $record = IamAccessRequest::query()
            ->where('id', $requestId)
            ->where('requester_id', $user->id)
            ->firstOrFail();

        if (! in_array($record->status, ['submitted', 'pending', 'under_review'], true)) {
            $this->dispatch('sweet-alert', icon: 'warning', title: 'Tidak Dapat Dibatalkan', text: 'Pengajuan yang sudah diproses tidak dapat dibatalkan.');

            return;
        }

        $record->status = 'cancelled';
        $record->save();

        UnifiedAuditLogger::record(
            stream: SystemAuditLog::STREAM_IAM,
            action: 'access_request.cancelled',
            subject: $record,
            metadata: ['description' => "Pengguna @{$user->username} membatalkan pengajuan akses #{$record->id}."],
            module: 'iam',
        );

        $this->dispatch('sweet-alert', icon: 'success', title: 'Dibatalkan', text: 'Pengajuan hak akses berhasil dibatalkan.');
    }

    public function search()
    {
        $query = IamAccessRequest::query()
            ->with(['reviewer'])
            ->where('requester_id', (int) Auth::id())
            ->orderByDesc('created_at');

        if ($this->statusFilter !== '') {
            $query->where('status', $this->statusFilter);
        }

        return $query;
    }

    /**
     * @return array<string, string>
     */
    public function getAvailablePermissionsProperty(): array
    {
        if (! Schema::hasTable('permissions')) {
            return [];
        }

        $user = Auth::user();
        $query = Permission::query()->orderBy('name');
        if ($user instanceof User && $user->hasRole('USER') && ! $user->isAdministrativeUser()) {
            $query->where('name', 'not like', 'signature.%');
        }

        return $query->get(['name', 'display_name'])->mapWithKeys(
            static fn (Permission $p): array => [$p->name => $p->display_name ? "{$p->display_name} ({$p->name})" : $p->name]
        )->all();
    }

    /**
     * @return array<string, string>
     */
    public function getAvailableRolesProperty(): array
    {
        if (! Schema::hasTable('roles')) {
            return [];
        }

        return Role::query()
            ->where('name', '!=', 'SUPER-ADMIN')
            ->orderByDesc('level')
            ->orderBy('name')
            ->get(['name', 'level'])
            ->mapWithKeys(static fn (Role $r): array => [$r->name => "{$r->name} (Lv. ".(int) ($r->level ?? 10).')'])
            ->all();
    }

    protected function resolveExpiresAt(string $duration): ?Carbon
    {
        return match ($duration) {
            '24h' => now()->addHours(24),
            '7d' => now()->addDays(7),
            '30d' => now()->addDays(30),
            '90d' => now()->addDays(90),
            default => null,
        };
    }

    public function render()
    {
        $hasTable = Schema::hasTable('iam_access_requests');
        $stats = ['total' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0];
        $requests = null;

        if ($this->readyToLoad && $hasTable) {
            $row = IamAccessRequest::query()
                ->where('requester_id', (int) Auth::id())
                ->selectRaw("COUNT(*) as total, SUM(CASE WHEN status IN ('submitted','pending','under_review') THEN 1 ELSE 0 END) as pending_cnt, SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_cnt, SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected_cnt")
                ->first();

            $stats = [
                'total' => (int) ($row->total ?? 0),
                'pending' => (int) ($row->pending_cnt ?? 0),
                'approved' => (int) ($row->approved_cnt ?? 0),
                'rejected' => (int) ($row->rejected_cnt ?? 0),
            ];

            $requests = $this->search()->paginate($this->perPage);
        }

        return view('livewire.account.my-access-requests', [
            'requests' => $requests,
            'stats' => $stats,
        ])->layout('layouts.base')->layoutData(['title' => 'Pengajuan Akses Saya']);
    }
}
