<?php

declare(strict_types=1);

namespace App\Livewire\System;

use App\Jobs\System\SendBroadcastNotificationJob;
use App\Jobs\Tracked\BulkDeleteNotificationDeliveriesJob;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use App\Policies\NotificationCenterPolicy;
use App\Services\System\NotificationCenterService;
use App\Traits\WithCustomPagination;
use App\Traits\WithJobProgress;
use App\Traits\WithTableFilter;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\On;
use Livewire\Component;
use Spatie\Permission\Models\Role;

class NotificationCenter extends Component
{
    use WithCustomPagination, WithJobProgress, WithProgressiveDeferredLoad, WithTableFilter;

    public string $activeTab = 'broadcast';

    // Broadcast Form Properties
    public string $title = '';

    public string $message = '';

    public string $targetRole = 'all';

    public bool $channel_in_app = true;

    public bool $channel_wa = false;

    public bool $channel_email = false;

    public bool $channel_broadcast = false;

    // Filter Properties for Logs
    public string $filter_channel = '';

    public string $filter_status = '';

    public array $channelOptions = [];

    public array $statusOptions = [];

    public array $roleOptions = [];

    protected $rules = [
        'title' => 'required|string|max:255',
        'message' => 'required|string',
        'targetRole' => 'required|string',
    ];

    public function mount(): void
    {
        $this->authorize('viewAny', NotificationCenterPolicy::class);
        $canBroadcast = auth()->user()->can('broadcast', NotificationCenterPolicy::class);
        $requestedTab = (string) request()->query('tab', '');
        if ($requestedTab !== '' && in_array($requestedTab, ['broadcast', 'logs', 'templates'], true)) {
            $this->activeTab = ($requestedTab === 'broadcast' && ! $canBroadcast) ? 'logs' : $requestedTab;
        } else {
            $this->activeTab = $canBroadcast ? 'broadcast' : 'logs';
        }
        $this->sortColumn = 'notification_deliveries.created_at';
        $this->sortDirection = 'desc';

        $this->channelOptions = [
            ['value' => '', 'label' => 'Semua Channel'],
            ['value' => 'in_app', 'label' => 'In-App'],
            ['value' => 'whatsapp', 'label' => 'WhatsApp (WAKU)'],
            ['value' => 'email', 'label' => 'Email'],
            ['value' => 'broadcast', 'label' => 'Real-Time Broadcast (Reverb)'],
        ];

        $this->statusOptions = [
            ['value' => '', 'label' => 'Semua Status'],
            ['value' => 'pending', 'label' => 'Pending'],
            ['value' => 'sent', 'label' => 'Sent'],
            ['value' => 'skipped', 'label' => 'Skipped'],
            ['value' => 'failed', 'label' => 'Failed'],
        ];

        $this->roleOptions = Role::query()
            ->orderByDesc('level')
            ->pluck('name')
            ->values()
            ->all();

        $this->mountWithProgressiveDeferredLoad();
    }

    public function filterDefinitions(): array
    {
        return [
            'filter_channel' => [],
            'filter_status' => [],
        ];
    }

    public function filterFields(): array
    {
        return [
            [
                'key' => 'filter_channel',
                'label' => 'Channel',
                'type' => 'select2',
                'options' => 'channelOptions',
                'col' => 'col-md-6',
            ],
            [
                'key' => 'filter_status',
                'label' => 'Status',
                'type' => 'select2',
                'options' => 'statusOptions',
                'col' => 'col-md-6',
            ],
        ];
    }

    public function changeTab(string $tab): void
    {
        if ($tab === 'broadcast' && ! auth()->user()->can('broadcast', NotificationCenterPolicy::class)) {
            $this->activeTab = 'logs';

            return;
        }

        $this->activeTab = in_array($tab, ['broadcast', 'logs', 'templates'], true) ? $tab : 'logs';
    }

    public function sendBroadcast(): void
    {
        $this->authorize('broadcast', NotificationCenterPolicy::class);
        $this->validate();

        $channels = [];
        if ($this->channel_in_app) {
            $channels[] = 'in_app';
        }
        if ($this->channel_wa) {
            $channels[] = 'whatsapp';
        }
        if ($this->channel_email) {
            $channels[] = 'email';
        }
        if ($this->channel_broadcast) {
            $channels[] = 'broadcast';
        }

        if ($channels === []) {
            $this->addError('channels', 'Pilih minimal satu channel pengiriman.');

            return;
        }

        $this->startJob(
            SendBroadcastNotificationJob::class,
            [
                $this->title,
                $this->message,
                $this->targetRole,
                $channels,
            ],
            [
                'title' => 'Broadcast Pesan',
                'message' => 'Menginisiasi pengiriman pesan broadcast...',
            ],
            (string) config('platform.notifications.queue', 'notifications')
        );

        $this->reset(['title', 'message', 'targetRole']);
        $this->channel_in_app = true;
        $this->channel_wa = false;
        $this->channel_email = false;
        $this->channel_broadcast = false;

        if (method_exists($this, 'alertMessage')) {
            $this->alertMessage('success', 'Broadcast Diproses', 'Pesan sedang dikirimkan melalui background job.', 2000);
        }
    }

    #[On('bulkAction')]
    public function bulkActionHandle(mixed $data): void
    {
        $this->authorize('broadcast', NotificationCenterPolicy::class);

        $action = is_array($data) && isset($data['bulkAction'])
            ? (string) $data['bulkAction']
            : (string) $this->bulkAction;

        if ($action !== 'delete') {
            return;
        }

        $isAllMatching = $data === 'ALL_MATCHING' || $this->selectAllMatching;
        $excludedIds = array_values(array_unique(array_filter(array_map('intval', (array) $this->excludedIds))));

        if ($isAllMatching) {
            $ids = [];
            $totalMatching = (int) ($this->totalData ?? (clone $this->search())->count('notification_deliveries.id'));
            $effectiveCount = max(0, $totalMatching - count($excludedIds));
            if ($effectiveCount === 0) {
                return;
            }
        } else {
            $rawSelected = is_array($data) && array_key_exists('selected', $data)
                ? $data['selected']
                : (is_array($data) ? $data : [$data]);
            $ids = array_values(array_unique(array_filter(array_map('intval', (array) $rawSelected))));
            if ($ids === []) {
                return;
            }
            $effectiveCount = count($ids);
        }

        $filterCriteria = [
            'textSearch' => (string) ($this->textSearch ?? ''),
            'filter_channel' => (string) $this->filter_channel,
            'filter_status' => (string) $this->filter_status,
            'excluded_ids' => $isAllMatching ? $excludedIds : [],
        ];

        $this->startJob(
            BulkDeleteNotificationDeliveriesJob::class,
            [
                $ids,
                $isAllMatching,
                $filterCriteria,
                (int) auth()->id(),
            ],
            [
                'title' => 'Hapus Massal Log Pengiriman',
                'message' => "Menghapus {$effectiveCount} log pengiriman notifikasi di latar belakang...",
                'total' => max(1, $effectiveCount),
                'actor_id' => auth()->id(),
                'excluded_ids' => $isAllMatching ? $excludedIds : [],
            ],
            (string) config('platform.notifications.queue', 'notifications')
        );

        $this->resetSelect();

        if (method_exists($this, 'alertMessage')) {
            $this->alertMessage('success', 'Tugas Dijadwalkan', "Penghapusan {$effectiveCount} log pengiriman sedang diproses di latar belakang.", 2500);
        }
    }

    public function triggerClearAllLogs(): void
    {
        $this->authorize('broadcast', NotificationCenterPolicy::class);
        $this->confirm('executeClearAllLogs', [], [
            'title' => 'Bersihkan Semua Riwayat?',
            'icon' => 'warning',
            'text' => 'Tindakan ini akan menghapus seluruh riwayat log pengiriman notifikasi secara permanen. Lanjutkan?',
        ]);
    }

    #[On('executeClearAllLogs')]
    public function executeClearAllLogs(): void
    {
        $this->authorize('broadcast', NotificationCenterPolicy::class);
        DB::table('notification_deliveries')->delete();

        if (method_exists($this, 'alertMessage')) {
            $this->alertMessage('success', 'Berhasil', 'Seluruh riwayat log berhasil dibersihkan.', 2000);
        }
    }

    public function search(): Builder
    {
        $service = app(NotificationCenterService::class);
        $query = $service->getDeliveryLogsQuery();

        if (! empty($this->textSearch)) {
            $likeOp = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $term = '%'.$this->textSearch.'%';
            $query->where(function ($q) use ($likeOp, $term): void {
                $q
                    ->where('users.name', $likeOp, $term)
                    ->orWhere('users.email', $likeOp, $term)
                    ->orWhere('notification_deliveries.recipient_masked', $likeOp, $term)
                    ->orWhere('notification_deliveries.template_key', $likeOp, $term);
            });
        }

        if (! empty($this->filter_channel)) {
            if ($this->filter_channel === 'whatsapp') {
                $query->whereIn('notification_deliveries.channel', ['whatsapp', 'wa']);
            } else {
                $query->where('notification_deliveries.channel', $this->filter_channel);
            }
        }

        if (! empty($this->filter_status)) {
            $query->where('notification_deliveries.status', $this->filter_status);
        }

        return $query;
    }

    public function render()
    {
        $viewData = [
            'canBroadcast' => auth()->user()->can('broadcast', NotificationCenterPolicy::class),
        ];

        if ($this->readyToLoad && $this->activeTab === 'logs') {
            $allowedSorts = [
                'notification_deliveries.id',
                'notification_deliveries.created_at',
                'notification_deliveries.sent_at',
                'users.name',
                'created_at',
                'sent_at',
            ];
            $sortCol = in_array($this->sortColumn, $allowedSorts, true)
                ? ($this->sortColumn === 'created_at' ? 'notification_deliveries.created_at' : ($this->sortColumn === 'sent_at' ? 'notification_deliveries.sent_at' : $this->sortColumn))
                : 'notification_deliveries.created_at';
            $sortDir = strtolower((string) $this->sortDirection) === 'asc' ? 'asc' : 'desc';

            $deliveryLogs = $this->search()
                ->orderBy($sortCol, $sortDir)
                ->paginate($this->perPage);

            $this->totalData = $deliveryLogs->total();
            $viewData['deliveryLogs'] = $deliveryLogs;
        }

        return view('livewire.system.notification-center', $viewData)
            ->layout('layouts.base')
            ->layoutData(['title' => 'Notification Center']);
    }
}
