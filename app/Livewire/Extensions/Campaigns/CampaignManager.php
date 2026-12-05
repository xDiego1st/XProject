<?php

declare(strict_types=1);

namespace App\Livewire\Extensions\Campaigns;

use App\Extensions\Campaigns\CampaignService;
use App\Models\NotificationCampaign;
use App\Models\NotificationTemplate;
use App\Platform\UI\Traits\WithCustomPagination;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use App\Platform\UI\Traits\WithTableFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Spatie\Permission\Models\Role;

class CampaignManager extends Component
{
    use WithCustomPagination, WithProgressiveDeferredLoad, WithTableFilter;

    #[Locked]
    public ?int $editingCampaignId = null;

    // Form Properties
    public string $campaignTitle = '';

    public string $templateKey = '';

    public string $customTitle = '';

    public string $customBody = '';

    public string $actionUrl = '#';

    public string $targetRole = '';

    public string $statusAccount = '1';

    public string $joinedFrom = '';

    public string $joinedTo = '';

    public string $audienceExtension = '';

    public string $scheduledAt = '';

    public bool $channelInApp = true;

    public bool $channelEmail = false;

    public bool $channelWhatsapp = false;

    public bool $channelBroadcast = false;

    // Filter Properties (explicitly declared for PHP 8.5 compliance)
    public string $filter_status = '';

    public array $statusOptions = [];

    public array $roleOptions = [];

    public array $templateOptions = [];

    public array $audienceExtensionOptions = [];

    public function mount(CampaignService $campaignService): void
    {
        $this->authorizeView($campaignService);

        $this->sortColumn = 'created_at';
        $this->sortDirection = 'desc';

        $this->statusOptions = [
            ['value' => '', 'label' => 'Semua Status'],
            ['value' => 'draft', 'label' => 'Draft'],
            ['value' => 'scheduled', 'label' => 'Terjadwal'],
            ['value' => 'running', 'label' => 'Berjalan'],
            ['value' => 'completed', 'label' => 'Selesai'],
            ['value' => 'failed', 'label' => 'Gagal'],
            ['value' => 'cancelled', 'label' => 'Dibatalkan'],
        ];

        $this->roleOptions = Role::query()
            ->orderByDesc('level')
            ->pluck('name')
            ->values()
            ->all();

        $this->templateOptions = NotificationTemplate::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['key', 'name'])
            ->map(static fn (NotificationTemplate $t): array => ['value' => $t->key, 'label' => "{$t->name} ({$t->key})"])
            ->all();

        $this->audienceExtensionOptions = collect($campaignService->audienceExtensions())
            ->map(static fn ($ext): array => ['value' => $ext->key(), 'label' => $ext->label()])
            ->values()
            ->all();
    }

    protected function authorizeView(CampaignService $campaignService): void
    {
        $user = auth()->user();
        if (! $user) {
            abort(403);
        }

        $campaignService->ensureModuleEnabled($user);

        if (! $user->hasAnyRole(['SUPER-ADMIN', 'ADMIN']) && ! $user->can('campaigns.view') && ! $user->can('campaigns.manage')) {
            abort(403, 'Anda tidak memiliki akses ke manajemen kampanye notifikasi.');
        }
    }

    protected function authorizeManage(CampaignService $campaignService): void
    {
        $user = auth()->user();
        if (! $user) {
            abort(403);
        }

        $campaignService->ensureModuleEnabled($user);

        if (! $user->hasAnyRole(['SUPER-ADMIN', 'ADMIN']) && ! $user->can('campaigns.manage')) {
            abort(403, 'Anda tidak memiliki wewenang untuk mengelola kampanye notifikasi.');
        }
    }

    public function filterDefinitions(): array
    {
        return [
            'filter_status' => [],
        ];
    }

    public function filterFields(): array
    {
        return [
            [
                'key' => 'filter_status',
                'label' => 'Status Kampanye',
                'type' => 'select2',
                'options' => 'statusOptions',
                'col' => 'col-md-6',
            ],
        ];
    }

    public function search(): Builder
    {
        $query = NotificationCampaign::query()->with('creator:id,name');

        if (! empty($this->textSearch)) {
            $likeOp = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $term = '%'.$this->textSearch.'%';
            $query->where(function (Builder $q) use ($likeOp, $term): void {
                $q->where('title', $likeOp, $term)
                    ->orWhere('template_key', $likeOp, $term)
                    ->orWhere('custom_body', $likeOp, $term);
            });
        }

        if (! empty($this->filter_status)) {
            $query->where('status', $this->filter_status);
        }

        $allowedSorts = ['id', 'title', 'status', 'scheduled_at', 'total_recipients', 'created_at'];
        $sortCol = in_array($this->sortColumn, $allowedSorts, true) ? $this->sortColumn : 'created_at';
        $sortDir = strtolower((string) $this->sortDirection) === 'asc' ? 'asc' : 'desc';

        return $query->orderBy($sortCol, $sortDir);
    }

    public function saveCampaign(CampaignService $campaignService, bool $dispatchImmediately = false): void
    {
        $this->authorizeManage($campaignService);

        $hasTemplate = trim($this->templateKey) !== '';

        $this->validate([
            'campaignTitle' => 'required|string|max:200',
            'templateKey' => 'nullable|string|exists:notification_templates,key',
            'customTitle' => 'nullable|string|max:255',
            'customBody' => $hasTemplate ? 'nullable|string|min:3' : 'required|string|min:3',
            'actionUrl' => 'nullable|string|max:500',
            'scheduledAt' => 'nullable|date',
        ], [
            'campaignTitle.required' => 'Judul kampanye wajib diisi.',
            'templateKey.exists' => 'Template notifikasi yang dipilih tidak valid.',
            'customBody.required' => 'Isi pesan kampanye wajib diisi jika tidak memilih template.',
        ]);

        $channels = [];
        if ($this->channelInApp) {
            $channels[] = 'in_app';
        }
        if ($this->channelEmail) {
            $channels[] = 'email';
        }
        if ($this->channelWhatsapp) {
            $channels[] = 'whatsapp';
        }
        if ($this->channelBroadcast) {
            $channels[] = 'broadcast';
        }

        if ($channels === []) {
            $this->addError('channels', 'Pilih minimal satu saluran pengiriman.');

            return;
        }

        $criteria = [];
        if ($this->targetRole !== '') {
            $criteria['roles'] = [$this->targetRole];
        }
        if ($this->statusAccount !== 'all' && $this->statusAccount !== '') {
            $criteria['status_account'] = (int) $this->statusAccount;
        } else {
            $criteria['status_account'] = 'all';
        }
        if ($this->joinedFrom !== '') {
            $criteria['joined_from'] = $this->joinedFrom;
        }
        if ($this->joinedTo !== '') {
            $criteria['joined_to'] = $this->joinedTo;
        }
        if ($this->audienceExtension !== '') {
            $criteria['audience_extension'] = $this->audienceExtension;
        }

        $campaign = $campaignService->createCampaign([
            'title' => $this->campaignTitle,
            'template_key' => $this->templateKey !== '' ? $this->templateKey : null,
            'channels' => $channels,
            'audience_criteria' => $criteria,
            'custom_title' => $this->customTitle !== '' ? $this->customTitle : ($hasTemplate ? '' : $this->campaignTitle),
            'custom_body' => $this->customBody,
            'action_url' => $this->actionUrl !== '' ? $this->actionUrl : '#',
            'scheduled_at' => $this->scheduledAt !== '' ? $this->scheduledAt : null,
            'status' => $this->scheduledAt !== '' ? NotificationCampaign::STATUS_SCHEDULED : NotificationCampaign::STATUS_DRAFT,
        ], auth()->user());

        if ($dispatchImmediately) {
            $token = $campaignService->dispatchCampaign($campaign, auth()->user());
            $this->jobToken = $token;
            $this->dispatch('scheduler-task-started', token: $token);
        }

        $this->resetForm();
        $this->dispatch('close-campaign-modal');

        if (method_exists($this, 'alertMessage')) {
            $this->alertMessage(
                'success',
                $dispatchImmediately ? 'Kampanye Dikirim' : 'Kampanye Disimpan',
                $dispatchImmediately
                    ? "Kampanye '{$campaign->title}' sedang diproses di latar belakang."
                    : "Kampanye '{$campaign->title}' berhasil disimpan."
            );
        }
    }

    public function dispatchNow(int $campaignId, CampaignService $campaignService): void
    {
        $this->authorizeManage($campaignService);

        $campaign = NotificationCampaign::findOrFail($campaignId);
        $token = $campaignService->dispatchCampaign($campaign, auth()->user(), false);
        $this->jobToken = $token;
        $this->dispatch('scheduler-task-started', token: $token);

        if (method_exists($this, 'alertMessage')) {
            $this->alertMessage('success', 'Kampanye Dijadwalkan', "Pengiriman kampanye '{$campaign->title}' dimulai.");
        }
    }

    public function retryFailed(int $campaignId, CampaignService $campaignService): void
    {
        $this->authorizeManage($campaignService);

        $campaign = NotificationCampaign::findOrFail($campaignId);
        $token = $campaignService->dispatchCampaign($campaign, auth()->user(), true);
        $this->jobToken = $token;
        $this->dispatch('scheduler-task-started', token: $token);

        if (method_exists($this, 'alertMessage')) {
            $this->alertMessage('info', 'Retry Penerima Gagal', "Mengulang pengiriman khusus penerima gagal pada '{$campaign->title}'.");
        }
    }

    public function cancelCampaign(int $campaignId, CampaignService $campaignService): void
    {
        $this->authorizeManage($campaignService);

        $campaign = NotificationCampaign::findOrFail($campaignId);
        $campaignService->cancelCampaign($campaign, auth()->user());

        if (method_exists($this, 'alertMessage')) {
            $this->alertMessage('warning', 'Kampanye Dibatalkan', "Kampanye '{$campaign->title}' telah dibatalkan.");
        }
    }

    public function deleteCampaign(int $campaignId, CampaignService $campaignService): void
    {
        $this->authorizeManage($campaignService);

        $campaign = NotificationCampaign::findOrFail($campaignId);
        $title = $campaign->title;
        $campaign->delete();

        if (method_exists($this, 'alertMessage')) {
            $this->alertMessage('success', 'Kampanye Dihapus', "Kampanye '{$title}' berhasil dihapus.");
        }
    }

    public function resetForm(): void
    {
        $this->reset([
            'editingCampaignId',
            'campaignTitle',
            'templateKey',
            'customTitle',
            'customBody',
            'targetRole',
            'joinedFrom',
            'joinedTo',
            'audienceExtension',
            'scheduledAt',
        ]);
        $this->actionUrl = '#';
        $this->statusAccount = '1';
        $this->channelInApp = true;
        $this->channelEmail = false;
        $this->channelWhatsapp = false;
        $this->channelBroadcast = false;
    }

    public function render()
    {
        $stats = [
            'total' => 0,
            'running' => 0,
            'completed' => 0,
            'sent_total' => 0,
        ];

        $campaigns = null;

        if ($this->readyToLoad) {
            $campaigns = $this->search()->paginate($this->perPage);
            $this->totalData = $campaigns->total();

            $agg = NotificationCampaign::query()
                ->selectRaw("
                    COUNT(*) as total_count,
                    SUM(CASE WHEN status IN ('running', 'scheduled') THEN 1 ELSE 0 END) as active_count,
                    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_count,
                    COALESCE(SUM(sent_count), 0) as sent_total
                ")
                ->first();

            $stats = [
                'total' => (int) ($agg->total_count ?? 0),
                'running' => (int) ($agg->active_count ?? 0),
                'completed' => (int) ($agg->completed_count ?? 0),
                'sent_total' => (int) ($agg->sent_total ?? 0),
            ];
        }

        $canManage = auth()->user()->hasAnyRole(['SUPER-ADMIN', 'ADMIN']) || auth()->user()->can('campaigns.manage');

        return view('livewire.extensions.campaigns.campaign-manager', [
            'campaigns' => $campaigns,
            'stats' => $stats,
            'canManage' => $canManage,
        ])->layout('layouts.base')->layoutData(['title' => 'Notification Campaigns']);
    }
}
