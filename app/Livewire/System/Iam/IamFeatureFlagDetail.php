<?php

namespace App\Livewire\System\Iam;

use App\Models\Iam\IamFeatureFlag;
use App\Models\Iam\IamFeatureFlagTarget;
use App\Models\Role;
use App\Models\User;
use App\Platform\Audit\SystemAuditLog;
use App\Platform\Audit\UnifiedAuditLogger;
use App\Platform\Iam\UnifiedAuthorizationService;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use App\Traits\WithSweetAlert;
use Livewire\Attributes\Locked;
use Livewire\Component;

class IamFeatureFlagDetail extends Component
{
    use WithProgressiveDeferredLoad;
    use WithSweetAlert;

    #[Locked]
    public int $flagId;

    public $flag;

    public $activeTab = 'targets';

    // Target Assignment Form
    public $targetType = 'role';

    public $targetId;

    public $targetIsEnabled = false; // By default flags are ON globally, targets usually used to OFF it for specific roles

    public $targetReason = '';

    // Data for select
    public $roles = [];

    public $users = [];

    public function mount(int $id)
    {
        $actor = auth()->user();
        if (! $actor || (! $actor->hasRole('SUPER-ADMIN') && ! $actor->can('iam.view') && ! $actor->can('iam.manage'))) {
            abort(403, 'Unauthorized.');
        }

        $this->flagId = $id;
        $this->loadFlag();
        $this->mountWithProgressiveDeferredLoad();

        if ($this->readyToLoad) {
            $this->loadTargetOptions();
        }
    }

    public function loadDataInit(): void
    {
        $this->readyToLoad = true;
        $this->loadTargetOptions();
    }

    private function loadTargetOptions(): void
    {
        if ($this->roles === []) {
            $this->roles = Role::orderBy('name')->get()->toArray();
        }
        if ($this->users === []) {
            $this->users = User::orderBy('name')->limit(100)->get(['id', 'name', 'email'])->toArray();
        }
    }

    public function loadFlag()
    {
        $this->flag = IamFeatureFlag::with(['targets'])->findOrFail($this->flagId);
    }

    public function switchTab($tab)
    {
        $this->activeTab = $tab;
    }

    public function updatedTargetType(): void
    {
        $this->targetId = null;
        $this->resetValidation('targetId');
        $this->dispatch('select2:sync-values');
    }

    public function toggleGlobal()
    {
        if (! auth()->user()?->hasRole('SUPER-ADMIN') && ! auth()->user()?->can('iam.manage')) {
            abort(403, 'Unauthorized.');
        }

        $this->loadFlag();
        $this->flag->is_enabled = ! $this->flag->is_enabled;
        $this->flag->updated_by = auth()->id();
        $this->flag->save();

        app(UnifiedAuthorizationService::class)->invalidateAllCache();

        $status = $this->flag->is_enabled ? 'ON' : 'OFF';
        UnifiedAuditLogger::record(
            stream: SystemAuditLog::STREAM_IAM,
            action: 'feature_flag.toggled',
            subject: $this->flag,
            metadata: ['description' => "Mengubah feature flag menjadi {$status} secara global"],
            module: 'iam',
        );

        $this->alertMessageSuccess('Berhasil', "Status global diubah menjadi {$status}.");
    }

    public function addTarget()
    {
        if (! auth()->user()?->hasRole('SUPER-ADMIN') && ! auth()->user()?->can('iam.manage')) {
            abort(403, 'Unauthorized.');
        }

        $this->validate([
            'targetType' => 'required|in:role,user',
            'targetId' => 'required|integer',
            'targetIsEnabled' => 'boolean',
            'targetReason' => 'nullable|string|max:255',
        ]);

        if ($this->targetType === 'role') {
            Role::findOrFail($this->targetId); // Validate existence
        } else {
            User::findOrFail($this->targetId); // Validate existence
        }

        // Check exists
        $exists = IamFeatureFlagTarget::where('feature_flag_id', $this->flagId)
            ->where('target_type', $this->targetType)
            ->where('target_id', $this->targetId)
            ->exists();

        if ($exists) {
            $this->alertMessageError('Gagal', 'Target tersebut sudah memiliki aturan (override) pada feature flag ini.');

            return;
        }

        IamFeatureFlagTarget::create([
            'feature_flag_id' => $this->flagId,
            'target_type' => $this->targetType,
            'target_id' => $this->targetId,
            'is_enabled' => $this->targetIsEnabled,
            'reason' => $this->targetReason,
            'created_by' => auth()->id(),
        ]);

        // Invalidate cache
        if ($this->targetType === 'user') {
            $user = User::find($this->targetId);
            if ($user) {
                app(UnifiedAuthorizationService::class)->invalidateCache($user);
            }
        } else {
            // For role, we must invalidate all cache or specific users with that role
            app(UnifiedAuthorizationService::class)->invalidateAllCache();
        }

        UnifiedAuditLogger::record(
            stream: SystemAuditLog::STREAM_IAM,
            action: 'feature_flag.target_added',
            subject: $this->flag,
            metadata: ['description' => "Menambahkan target override ({$this->targetType}) = ".($this->targetIsEnabled ? 'ON' : 'OFF')],
            module: 'iam',
        );

        $this->reset(['targetId', 'targetReason', 'targetIsEnabled']);
        $this->loadFlag();
        $this->alertMessageSuccess('Berhasil', 'Target override berhasil ditambahkan.');
        $this->dispatch('select2:sync-values');
        $this->dispatch('close-modal', modal: '#modalAddTarget');
    }

    public function removeTarget($id)
    {
        if (! auth()->user()?->hasRole('SUPER-ADMIN') && ! auth()->user()?->can('iam.manage')) {
            abort(403, 'Unauthorized.');
        }

        $this->loadFlag();

        $target = IamFeatureFlagTarget::where('feature_flag_id', $this->flagId)->findOrFail($id);
        $target->delete();

        app(UnifiedAuthorizationService::class)->invalidateAllCache();

        UnifiedAuditLogger::record(
            stream: SystemAuditLog::STREAM_IAM,
            action: 'feature_flag.target_removed',
            subject: $this->flag,
            metadata: ['description' => 'Menghapus target override'],
            module: 'iam',
        );

        $this->loadFlag();
        $this->alertMessageSuccess('Berhasil', 'Target override berhasil dihapus.');
    }

    public function render()
    {
        return view('livewire.system.iam.iam-feature-flag-detail')
            ->layout('layouts.base')
            ->layoutData(['title' => 'IAM Center — Feature Flag Detail']);
    }
}
