<?php

declare(strict_types=1);

namespace App\Livewire\Page\System\User;

use App\Models\User;
use App\Platform\Audit\SystemAuditLog;
use App\Platform\Audit\UnifiedAuditLogger;
use App\Platform\Auth\AuthSessionInvalidator;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use App\Traits\WithSweetAlert;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

class PageUserDetail extends Component
{
    use WithPagination;
    use WithProgressiveDeferredLoad;
    use WithSweetAlert;

    #[Locked]
    public $userId;

    public User $targetUser;

    public $showUserModal = false;

    public bool $showAuditDetailModal = false;

    #[Locked]
    public ?int $selectedAuditId = null;

    public function openUserModal(): void
    {
        $this->authorize('update', $this->targetUser);
        $this->showUserModal = true;
    }

    #[On('TriggerWhenClosedModals')]
    public function triggerClose(): void
    {
        $this->showUserModal = false;
        $this->targetUser->refresh();
        $this->targetUser->load(['roles.permissions']);
    }

    public function mount($id): void
    {
        try {
            $decryptedId = decrypt($id);
        } catch (\Exception $e) {
            abort(404);
        }

        $this->userId = $decryptedId;
        $this->targetUser = User::with(['roles.permissions'])->findOrFail($this->userId);

        if (auth()->id() !== (int) $this->userId && Gate::denies('view', $this->targetUser)) {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        $this->mountWithProgressiveDeferredLoad();
    }

    public function viewAuditDetail(int $auditId): void
    {
        if (auth()->id() !== (int) $this->userId && Gate::denies('view', $this->targetUser)) {
            abort(403);
        }

        $exists = Schema::hasTable('system_audit_logs')
            && SystemAuditLog::query()
                ->where('actor_id', $this->userId)
                ->where('id', $auditId)
                ->exists();

        if ($exists) {
            $this->selectedAuditId = $auditId;
            $this->showAuditDetailModal = true;
        }
    }

    public function closeAuditDetailModal(): void
    {
        $this->showAuditDetailModal = false;
        $this->selectedAuditId = null;
    }

    public function resetPassword(): void
    {
        $check = Gate::inspect('resetPassword', $this->targetUser);
        if ($check->allowed() && auth()->user()->canManage($this->targetUser)) {
            $this->targetUser->onBulkAction('reset_password');
            $this->alertMessageSuccess('Password pengguna berhasil direset ke sandi acak aman. Pengguna wajib mengganti sandi saat login berikutnya.');
            $this->dispatch('user-updated');
        } else {
            $this->alertMessageError($check->message() ?? 'Anda tidak memiliki izin untuk mengelola akun pengguna ini.');
        }
    }

    public function reset2FA(): void
    {
        $check = Gate::inspect('reset2fa', $this->targetUser);
        if ($check->allowed() && auth()->user()->canManage($this->targetUser)) {
            $this->targetUser->onBulkAction('reset_2fa');
            $this->targetUser->refresh();
            $this->alertMessageSuccess('Two-Factor Authentication (2FA) berhasil dinonaktifkan/direset.');
            $this->dispatch('user-updated');
        } else {
            $this->alertMessageError($check->message() ?? 'Anda tidak memiliki izin untuk mengelola akun pengguna ini.');
        }
    }

    public function forceLogout(): void
    {
        $check = Gate::inspect('forceLogout', $this->targetUser);
        if ($check->allowed() && auth()->user()->canManage($this->targetUser)) {
            $this->targetUser->onBulkAction('force_logout');
            $this->alertMessageSuccess('Pengguna berhasil di-force logout dari seluruh sesi aktif.');
            $this->dispatch('user-updated');
        } else {
            $this->alertMessageError($check->message() ?? 'Anda tidak memiliki izin untuk mengelola akun pengguna ini.');
        }
    }

    public function toggleAccountStatus(): void
    {
        $check = Gate::inspect('toggleStatus', $this->targetUser);
        if ($check->denied()) {
            $this->alertMessageError($check->message() ?? 'Anda tidak memiliki izin untuk mengubah status akun pengguna ini.');

            return;
        }

        $wasActive = (int) ($this->targetUser->status_account ?? 1) === 1;
        $newStatus = $wasActive ? 0 : 1;

        $this->targetUser->status_account = $newStatus;
        $this->targetUser->save();

        if ($newStatus === 0) {
            app(AuthSessionInvalidator::class)->invalidateAllForUser($this->targetUser);
        }

        UnifiedAuditLogger::record(
            stream: SystemAuditLog::STREAM_IAM,
            action: $newStatus === 0 ? 'user.suspended' : 'user.activated',
            subject: $this->targetUser,
            oldValues: ['status_account' => $wasActive ? 1 : 0],
            newValues: ['status_account' => $newStatus],
            metadata: [
                'description' => $newStatus === 0
                    ? "Menangguhkan akun @{$this->targetUser->username} melalui halaman detail pengguna."
                    : "Mengaktifkan kembali akun @{$this->targetUser->username} melalui halaman detail pengguna.",
            ],
            module: 'users',
            severity: $newStatus === 0 ? 'warning' : 'info',
        );

        $this->targetUser->refresh();
        $this->alertMessageSuccess(
            $newStatus === 0
                ? 'Akun pengguna berhasil ditangguhkan dan seluruh sesi aktif telah dicabut.'
                : 'Akun pengguna berhasil diaktifkan kembali.'
        );
        $this->dispatch('user-updated');
    }

    public function render()
    {
        $hasAuditTable = $this->readyToLoad && Schema::hasTable('system_audit_logs');

        if ($hasAuditTable) {
            $loginHistory = SystemAuditLog::query()
                ->where('actor_id', $this->userId)
                ->whereIn('stream', [SystemAuditLog::STREAM_AUTH, SystemAuditLog::STREAM_SECURITY])
                ->whereIn('action', ['login_success', 'login_failed', 'logout'])
                ->orderByDesc('occurred_at')
                ->orderByDesc('id')
                ->paginate(10, ['*'], 'loginPage');

            $auditTrailLogs = SystemAuditLog::query()
                ->where('actor_id', $this->userId)
                ->orderByDesc('occurred_at')
                ->orderByDesc('id')
                ->paginate(10, ['*'], 'auditPage');

            $loginHistoryCount = $loginHistory->total();
            $auditTrailCount = $auditTrailLogs->total();

            $selectedAudit = ($this->showAuditDetailModal && $this->selectedAuditId !== null)
                ? SystemAuditLog::query()->where('actor_id', $this->userId)->find($this->selectedAuditId)
                : null;
        } else {
            $loginHistory = new LengthAwarePaginator([], 0, 10);
            $auditTrailLogs = new LengthAwarePaginator([], 0, 10);
            $loginHistoryCount = 0;
            $auditTrailCount = 0;
            $selectedAudit = null;
        }

        return view('livewire.page.system.user.page-user-detail', [
            'loginHistoryCount' => $loginHistoryCount,
            'auditTrailCount' => $auditTrailCount,
            'loginHistory' => $loginHistory,
            'auditTrailLogs' => $auditTrailLogs,
            'selectedAudit' => $selectedAudit,
        ])
            ->layout('layouts.base')
            ->layoutData(['title' => 'Detail Pengguna: '.$this->targetUser->name]);
    }
}
