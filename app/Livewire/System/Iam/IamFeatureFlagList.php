<?php

namespace App\Livewire\System\Iam;

use App\Models\Iam\IamFeatureFlag;
use App\Models\Iam\IamFeatureFlagTarget;
use App\Platform\Audit\SystemAuditLog;
use App\Platform\Audit\UnifiedAuditLogger;
use App\Platform\Iam\UnifiedAuthorizationService;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use App\Traits\WithCustomPagination;
use App\Traits\WithTableFilter;
use Livewire\Component;

class IamFeatureFlagList extends Component
{
    use WithCustomPagination, WithProgressiveDeferredLoad, WithTableFilter;

    public string $search = '';

    // Filter properties
    public $filter_status;

    public $filter_category;

    // Form Add
    public $key;

    public $display_name;

    public $description;

    public $category = 'general';

    public $is_enabled = true;

    protected $rules = [
        'key' => 'required|string|max:100|unique:iam_feature_flags,key',
        'display_name' => 'required|string|max:150',
        'description' => 'nullable|string|max:1000',
        'category' => 'required|string|max:50',
        'is_enabled' => 'boolean',
    ];

    public function mount()
    {
        $actor = auth()->user();
        if (! $actor || (! $actor->hasRole('SUPER-ADMIN') && ! $actor->can('iam.view') && ! $actor->can('iam.manage'))) {
            abort(403, 'Unauthorized.');
        }

        $this->bulkModel = IamFeatureFlag::class;
        $this->mountWithProgressiveDeferredLoad();
    }

    public function authorizeBulkAction(string $action, mixed $target): bool
    {
        $actor = auth()->user();

        return (bool) ($actor && ($actor->hasRole('SUPER-ADMIN') || $actor->can('iam.manage')));
    }

    protected function filterDefinitions(): array
    {
        return [
            'filter_status' => [
                'type' => 'callback',
                'callback' => function ($query, $value) {
                    $query->where('is_enabled', $value === 'on');
                },
            ],
            'filter_category' => [
                'type' => 'column',
                'field' => 'category',
            ],
        ];
    }

    public function filterFields(): array
    {
        return [
            [
                'key' => 'filter_status',
                'label' => 'Status Global',
                'type' => 'select',
                'options' => 'statusOptions',
                'placeholder' => 'Semua Status',
                'col' => 'col-md-6',
            ],
            [
                'key' => 'filter_category',
                'label' => 'Kategori',
                'type' => 'select',
                'options' => 'categoryOptions',
                'placeholder' => 'Semua Kategori',
                'col' => 'col-md-6',
            ],
        ];
    }

    public function getStatusOptionsProperty(): array
    {
        return [
            'on' => 'ON (Aktif)',
            'off' => 'OFF (Mati)',
        ];
    }

    public function getCategoryOptionsProperty(): array
    {
        return IamFeatureFlag::select('category')->distinct()->pluck('category', 'category')->toArray();
    }

    public function search()
    {
        $query = IamFeatureFlag::withCount('targets');

        if ($this->search) {
            $likeOp = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $query->where(function ($q) use ($likeOp) {
                $q->where('key', $likeOp, "%{$this->search}%")
                    ->orWhere('display_name', $likeOp, "%{$this->search}%");
            });
        }

        $query = $this->applyFilters($query);

        $allowedSort = ['id', 'key', 'display_name', 'category', 'is_enabled', 'created_at', 'updated_at'];
        $sortDir = strtolower((string) $this->sortDirection) === 'asc' ? 'asc' : 'desc';
        if ($this->sortColumn && in_array($this->sortColumn, $allowedSort, true)) {
            $query->orderBy($this->sortColumn, $sortDir);
        } else {
            $query->orderBy('created_at', 'desc');
        }

        return $query;
    }

    public function toggleFlag($id)
    {
        if (! auth()->user()?->hasRole('SUPER-ADMIN') && ! auth()->user()?->can('iam.manage')) {
            abort(403, 'Unauthorized.');
        }

        $flag = IamFeatureFlag::findOrFail($id);
        $flag->is_enabled = ! $flag->is_enabled;
        $flag->updated_by = auth()->id();
        $flag->save();

        // Invalidate all permissions cache since global feature flag affects everyone
        app(UnifiedAuthorizationService::class)->invalidateAllCache();

        $status = $flag->is_enabled ? 'ON' : 'OFF';
        UnifiedAuditLogger::record(
            stream: SystemAuditLog::STREAM_IAM,
            action: 'feature_flag.toggled',
            subject: $flag,
            metadata: ['description' => "Mengubah feature flag menjadi {$status}"],
            module: 'iam',
        );

        $this->dispatch('sweet-alert', icon: 'success', title: 'Berhasil', text: "Feature flag berhasil diubah menjadi {$status}.");
    }

    public function saveFlag()
    {
        if (! auth()->user()?->hasRole('SUPER-ADMIN') && ! auth()->user()?->can('iam.manage')) {
            abort(403, 'Unauthorized.');
        }

        $this->validate();

        $flag = IamFeatureFlag::create([
            'key' => $this->key,
            'display_name' => $this->display_name,
            'description' => $this->description,
            'category' => $this->category,
            'is_enabled' => $this->is_enabled,
            'created_by' => auth()->id(),
        ]);

        UnifiedAuditLogger::record(
            stream: SystemAuditLog::STREAM_IAM,
            action: 'feature_flag.created',
            subject: $flag,
            metadata: ['description' => 'Membuat feature flag baru'],
            module: 'iam',
        );

        $this->reset(['key', 'display_name', 'description', 'category', 'is_enabled']);
        $this->dispatch('sweet-alert', icon: 'success', title: 'Berhasil', text: 'Feature flag berhasil dibuat.');
        $this->dispatch('close-modal', modal: '#modalAddFlag');
    }

    public function deleteFlag($id)
    {
        if (! auth()->user()?->hasRole('SUPER-ADMIN') && ! auth()->user()?->can('iam.manage')) {
            abort(403, 'Unauthorized.');
        }

        $flag = IamFeatureFlag::findOrFail($id);
        $name = $flag->display_name;
        $flag->delete(); // Cascade deletes targets based on migration

        app(UnifiedAuthorizationService::class)->invalidateAllCache();

        UnifiedAuditLogger::record(
            stream: SystemAuditLog::STREAM_IAM,
            action: 'feature_flag.deleted',
            metadata: ['description' => "Menghapus feature flag: {$name}"],
            module: 'iam',
            severity: 'warning',
        );

        $this->dispatch('sweet-alert', icon: 'success', title: 'Berhasil', text: 'Feature flag berhasil dihapus.');
    }

    public function render()
    {
        if (! $this->readyToLoad) {
            return view('livewire.system.iam.iam-feature-flag-list', [
                'data' => null,
                'totalFlags' => 0,
                'activeFlags' => 0,
                'inactiveFlags' => 0,
                'totalTargets' => 0,
            ])->layout('layouts.base')->layoutData(['title' => 'IAM Center — Feature Flags']);
        }

        return view('livewire.system.iam.iam-feature-flag-list', [
            'data' => $this->search()->paginate($this->perPage),
            'totalFlags' => IamFeatureFlag::count(),
            'activeFlags' => IamFeatureFlag::where('is_enabled', true)->count(),
            'inactiveFlags' => IamFeatureFlag::where('is_enabled', false)->count(),
            'totalTargets' => IamFeatureFlagTarget::count(),
        ])->layout('layouts.base')->layoutData(['title' => 'IAM Center — Feature Flags']);
    }
}
