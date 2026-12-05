<?php

declare(strict_types=1);

namespace App\Livewire\System\Iam;

use App\Models\Iam\IamAccessRequest;
use App\Models\Iam\IamAccessRequestComment;
use App\Models\Iam\IamUserOverride;
use App\Models\Permission;
use App\Models\Role;
use App\Platform\Audit\SystemAuditLog;
use App\Platform\Audit\UnifiedAuditLogger;
use App\Platform\Iam\SudoModeService;
use App\Platform\Iam\UnifiedAuthorizationService;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use Livewire\Attributes\Locked;
use Livewire\Component;

class IamAccessRequestDetail extends Component
{
    use WithProgressiveDeferredLoad;

    #[Locked]
    public int $requestId;

    public ?IamAccessRequest $accessRequest = null;

    public string $reviewerNotes = '';

    public string $newComment = '';

    public bool $isInternalComment = false;

    public function mount(int $id): void
    {
        $this->requestId = $id;
        $this->loadRequest();

        $actor = auth()->user();
        $isOwner = $actor && (int) $this->accessRequest?->requester_id === (int) $actor->id;
        if (! $actor || (! $isOwner && ! $actor->hasRole('SUPER-ADMIN') && ! $actor->can('iam.view') && ! $actor->can('iam.manage'))) {
            abort(403, 'Unauthorized.');
        }

        $this->mountWithProgressiveDeferredLoad();
    }

    public function loadRequest(): void
    {
        $this->accessRequest = IamAccessRequest::with(['requester', 'reviewer', 'comments.user'])->findOrFail($this->requestId);
    }

    public function addComment(): void
    {
        $this->loadRequest();
        $actor = auth()->user();
        $isOwner = $actor && (int) $this->accessRequest->requester_id === (int) $actor->id;
        if (! $actor || (! $isOwner && ! $actor->hasRole('SUPER-ADMIN') && ! $actor->can('iam.view') && ! $actor->can('iam.manage'))) {
            abort(403, 'Unauthorized.');
        }

        $this->validate([
            'newComment' => 'required|string|max:2000',
        ]);

        IamAccessRequestComment::create([
            'access_request_id' => $this->accessRequest->id,
            'user_id' => $actor->id,
            'comment' => trim($this->newComment),
            'is_internal' => $isOwner ? false : $this->isInternalComment,
        ]);

        $this->reset(['newComment', 'isInternalComment']);
        $this->loadRequest();
        $this->dispatch('sweet-alert', icon: 'success', title: 'Komentar Ditambahkan', text: 'Catatan diskusi berhasil disimpan.');
    }

    public function approve(): void
    {
        $actor = auth()->user();
        if (! $actor || (! $actor->hasRole('SUPER-ADMIN') && ! $actor->can('iam.manage'))) {
            abort(403, 'Unauthorized.');
        }

        // Always re-fetch from locked $requestId to prevent state tampering
        $this->loadRequest();

        if (! in_array($this->accessRequest->status, ['submitted', 'under_review', 'pending'], true)) {
            $this->dispatch('sweet-alert', icon: 'error', title: 'Gagal', text: 'Pengajuan ini tidak lagi berstatus menunggu tinjauan.');

            return;
        }

        $this->validate([
            'reviewerNotes' => 'nullable|string|max:1000',
        ]);

        $requester = $this->accessRequest->requester;
        $targets = array_values(array_filter(array_map('strval', (array) $this->accessRequest->requested_targets)));

        // Prevent self-approval of access requests
        if ($requester && (int) $requester->id === (int) $actor->id) {
            abort(403, 'Anda tidak diperbolehkan menyetujui pengajuan hak akses milik Anda sendiri.');
        }

        if ($requester && ! $actor->hasRole('SUPER-ADMIN') && ! $actor->canManage($requester)) {
            abort(403, 'Anda tidak memiliki otoritas hierarki untuk mengelola hak akses pemohon ini.');
        }

        if ($this->accessRequest->request_type === 'permission' && $requester) {
            foreach ($targets as $permName) {
                if (! $actor->hasRole('SUPER-ADMIN') && ! $actor->can($permName)) {
                    abort(403, "Anda tidak dapat menyetujui izin [{$permName}] yang tidak Anda miliki.");
                }
                if ($requester->hasRole('USER') && ! $requester->isAdministrativeUser() && str_starts_with($permName, 'signature.')) {
                    abort(403, 'Role USER tidak diperbolehkan memiliki izin penandatanganan dokumen (TTD).');
                }
            }

            foreach ($targets as $permName) {
                $permission = Permission::where('name', $permName)->first();
                if ($permission) {
                    IamUserOverride::updateOrCreate(
                        [
                            'user_id' => $requester->id,
                            'permission_id' => $permission->id,
                        ],
                        [
                            'effect' => 'allow',
                            'reason' => "Approval Request #{$this->accessRequest->id}: ".($this->accessRequest->business_justification ?? $this->accessRequest->reason),
                            'granted_by' => $actor->id,
                            'approved_by' => $actor->id,
                            'expires_at' => $this->accessRequest->requested_expires_at,
                            'is_active' => true,
                        ]
                    );
                }
            }
            app(UnifiedAuthorizationService::class)->invalidateCache($requester);
        } elseif ($this->accessRequest->request_type === 'role' && $requester) {
            $validRoles = [];
            foreach ($targets as $roleName) {
                $roleModel = Role::where('name', $roleName)->first();
                if (! $roleModel) {
                    abort(422, "Role [{$roleName}] tidak ditemukan.");
                }

                $targetLevel = (int) ($roleModel->level ?? Role::getDefaultLevel($roleModel->name));
                if (strtoupper($roleModel->name) === 'SUPER-ADMIN' || $targetLevel >= 100) {
                    if (! $actor->hasRole('SUPER-ADMIN')) {
                        abort(403, 'Hanya SUPER-ADMIN yang dapat menyetujui pengajuan peran SUPER-ADMIN.');
                    }
                    app(SudoModeService::class)->ensureActive('Sudo Mode diperlukan untuk menyetujui pengajuan peran SUPER-ADMIN.');
                } elseif (! $actor->hasRole('SUPER-ADMIN') && $actor->highestRoleLevel() <= $targetLevel) {
                    abort(403, "Anda tidak dapat menyetujui peran [{$roleModel->name}] dengan level otoritas lebih tinggi atau setara.");
                }

                $validRoles[] = $roleModel->name;
            }

            if ($validRoles !== []) {
                $requester->syncRoles($validRoles);
            }
            app(UnifiedAuthorizationService::class)->invalidateCache($requester);
        }

        $this->accessRequest->status = 'approved';
        $this->accessRequest->reviewer_id = $actor->id;
        $this->accessRequest->reviewer_notes = $this->reviewerNotes;
        $this->accessRequest->reviewed_at = now();
        $this->accessRequest->applied_at = now();
        $this->accessRequest->applied_by = $actor->id;
        $this->accessRequest->save();

        UnifiedAuditLogger::record(
            stream: SystemAuditLog::STREAM_IAM,
            action: 'access_request.approved',
            subject: $requester,
            metadata: ['description' => "Menyetujui pengajuan hak akses #{$this->accessRequest->id}"],
            module: 'iam',
        );

        $this->loadRequest();
        $this->dispatch('sweet-alert', icon: 'success', title: 'Disetujui', text: 'Pengajuan berhasil disetujui dan hak akses telah diberikan.');
        $this->dispatch('close-modal', modal: '#modalReview');
    }

    public function reject(): void
    {
        $actor = auth()->user();
        if (! $actor || (! $actor->hasRole('SUPER-ADMIN') && ! $actor->can('iam.manage'))) {
            abort(403, 'Unauthorized.');
        }

        $this->loadRequest();

        if (! in_array($this->accessRequest->status, ['submitted', 'under_review', 'pending'], true)) {
            $this->dispatch('sweet-alert', icon: 'error', title: 'Gagal', text: 'Pengajuan ini tidak lagi berstatus menunggu tinjauan.');

            return;
        }

        $this->validate([
            'reviewerNotes' => 'required|string|max:1000',
        ], [
            'reviewerNotes.required' => 'Catatan penolakan wajib diisi.',
        ]);

        $this->accessRequest->status = 'rejected';
        $this->accessRequest->reviewer_id = auth()->id();
        $this->accessRequest->reviewer_notes = $this->reviewerNotes;
        $this->accessRequest->reviewed_at = now();
        $this->accessRequest->save();

        UnifiedAuditLogger::record(
            stream: SystemAuditLog::STREAM_IAM,
            action: 'access_request.rejected',
            subject: $this->accessRequest->requester,
            metadata: ['description' => "Menolak pengajuan hak akses #{$this->accessRequest->id}"],
            module: 'iam',
            severity: 'warning',
        );

        $this->loadRequest();
        $this->dispatch('sweet-alert', icon: 'success', title: 'Ditolak', text: 'Pengajuan telah ditolak.');
        $this->dispatch('close-modal', modal: '#modalReview');
    }

    public function render()
    {
        return view('livewire.system.iam.iam-access-request-detail')
            ->layout('layouts.base')
            ->layoutData(['title' => 'IAM Center — Review Access Request']);
    }
}
