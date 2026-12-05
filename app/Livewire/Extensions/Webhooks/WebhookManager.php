<?php

declare(strict_types=1);

namespace App\Livewire\Extensions\Webhooks;

use App\Extensions\Webhooks\Jobs\DeliverWebhookJob;
use App\Extensions\Webhooks\Models\WebhookDelivery;
use App\Extensions\Webhooks\Models\WebhookEndpoint;
use App\Extensions\Webhooks\Services\WebhookDispatcherService;
use App\Platform\Audit\SystemAuditLog;
use App\Platform\Audit\UnifiedAuditLogger;
use App\Platform\Iam\SudoModeService;
use App\Platform\Security\UrlSafetyValidator;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use App\Traits\WithCustomPagination;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;
use Livewire\Component;

class WebhookManager extends Component
{
    use WithCustomPagination;
    use WithProgressiveDeferredLoad;

    #[Url(as: 'tab')]
    public string $activeTab = 'endpoints';

    public string $search = '';

    // Create / Edit Endpoint Modal
    public bool $showEndpointModal = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $url = '';

    /** @var array<int, string> */
    public array $events = ['*'];

    public int $timeoutSeconds = 10;

    public int $maxRetries = 5;

    public int $circuitBreakerThreshold = 10;

    public bool $isActive = true;

    // One-time revealed secret notice
    public ?string $revealedSecret = null;

    // Rotate secret Sudo Modal
    public bool $showRotateModal = false;

    public ?int $rotateTargetId = null;

    public string $sudoPassword = '';

    public function mount(): void
    {
        if (Gate::denies('viewAny', WebhookEndpoint::class)) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses Webhooks Hub.');
        }

        if (! in_array($this->activeTab, ['endpoints', 'deliveries'], true)) {
            $this->activeTab = 'endpoints';
        }

        $this->mountWithProgressiveDeferredLoad();
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['endpoints', 'deliveries'], true)) {
            $this->activeTab = $tab;
            $this->resetPage();
        }
    }

    public function dismissRevealedSecret(): void
    {
        $this->revealedSecret = null;
    }

    public function openCreateModal(): void
    {
        if (Gate::denies('create', WebhookEndpoint::class)) {
            abort(403);
        }

        $this->reset(['editingId', 'name', 'url']);
        $this->events = ['*'];
        $this->timeoutSeconds = 10;
        $this->maxRetries = 5;
        $this->circuitBreakerThreshold = 10;
        $this->isActive = true;
        $this->resetValidation();
        $this->showEndpointModal = true;
    }

    public function openEditModal(int $id): void
    {
        $ep = WebhookEndpoint::query()->findOrFail($id);
        if (Gate::denies('update', $ep)) {
            abort(403);
        }

        $this->editingId = $ep->id;
        $this->name = (string) $ep->name;
        $this->url = (string) $ep->url;
        $this->events = array_values(array_filter(array_map('strval', (array) ($ep->events ?? ['*']))));
        $this->timeoutSeconds = (int) $ep->timeout_seconds;
        $this->maxRetries = (int) $ep->max_retries;
        $this->circuitBreakerThreshold = (int) $ep->circuit_breaker_threshold;
        $this->isActive = (bool) $ep->is_active;
        $this->resetValidation();
        $this->showEndpointModal = true;
    }

    public function closeEndpointModal(): void
    {
        $this->showEndpointModal = false;
    }

    public function saveEndpoint(): void
    {
        $existing = $this->editingId ? WebhookEndpoint::query()->findOrFail($this->editingId) : null;
        if ($existing) {
            if (Gate::denies('update', $existing)) {
                abort(403);
            }
        } elseif (Gate::denies('create', WebhookEndpoint::class)) {
            abort(403);
        }

        $this->validate([
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'url' => ['required', 'string', 'max:500', 'url'],
            'events' => ['required', 'array', 'min:1'],
            'events.*' => ['string', 'max:120'],
            'timeoutSeconds' => ['required', 'integer', 'min:2', 'max:30'],
            'maxRetries' => ['required', 'integer', 'min:1', 'max:10'],
            'circuitBreakerThreshold' => ['required', 'integer', 'min:3', 'max:50'],
        ]);

        $cleanUrl = trim($this->url);
        if (! UrlSafetyValidator::isSafeExternalUrl($cleanUrl)) {
            $this->addError('url', 'URL endpoint ditolak oleh proteksi SSRF (wajib HTTP/HTTPS publik, bukan IP privat/loopback).');

            return;
        }

        $dispatcher = app(WebhookDispatcherService::class);
        $cleanEvents = array_values(array_unique(array_filter(array_map('trim', $this->events))));

        if ($existing) {
            $existing->update([
                'name' => trim($this->name),
                'url' => $cleanUrl,
                'events' => $cleanEvents,
                'timeout_seconds' => $this->timeoutSeconds,
                'max_retries' => $this->maxRetries,
                'circuit_breaker_threshold' => $this->circuitBreakerThreshold,
                'is_active' => $this->isActive,
                'disabled_at' => $this->isActive ? null : $existing->disabled_at,
                'disabled_reason' => $this->isActive ? null : $existing->disabled_reason,
                'consecutive_failures' => $this->isActive ? 0 : $existing->consecutive_failures,
            ]);

            UnifiedAuditLogger::record(
                stream: SystemAuditLog::STREAM_SYSTEM,
                action: 'webhook.endpoint_updated',
                subject: $existing,
                newValues: ['name' => $existing->name, 'url' => $existing->url, 'is_active' => $existing->is_active],
                module: 'webhooks',
            );
            $msg = "Endpoint webhook '{$existing->name}' berhasil diperbarui.";
        } else {
            $secret = $dispatcher->generateSecret();
            $created = WebhookEndpoint::query()->create([
                'name' => trim($this->name),
                'url' => $cleanUrl,
                'secret' => $secret,
                'events' => $cleanEvents,
                'timeout_seconds' => $this->timeoutSeconds,
                'max_retries' => $this->maxRetries,
                'circuit_breaker_threshold' => $this->circuitBreakerThreshold,
                'is_active' => $this->isActive,
                'created_by' => Auth::id(),
            ]);

            $this->revealedSecret = $secret;
            UnifiedAuditLogger::record(
                stream: SystemAuditLog::STREAM_SYSTEM,
                action: 'webhook.endpoint_created',
                subject: $created,
                newValues: ['name' => $created->name, 'url' => $created->url, 'events' => $cleanEvents],
                module: 'webhooks',
            );
            $msg = "Endpoint webhook '{$created->name}' berhasil dibuat. Simpan signing secret yang tampil sekali ini.";
        }

        $this->showEndpointModal = false;
        $this->dispatch('sweet-alert', icon: 'success', title: 'Berhasil', text: $msg);
    }

    public function openRotateModal(int $id): void
    {
        $ep = WebhookEndpoint::query()->findOrFail($id);
        if (Gate::denies('update', $ep)) {
            abort(403);
        }

        $this->rotateTargetId = $ep->id;
        $this->sudoPassword = '';
        $this->resetErrorBag('sudoPassword');
        $this->showRotateModal = true;
    }

    public function closeRotateModal(): void
    {
        $this->showRotateModal = false;
        $this->rotateTargetId = null;
        $this->sudoPassword = '';
    }

    public function confirmRotateSecret(): void
    {
        $ep = WebhookEndpoint::query()->findOrFail((int) $this->rotateTargetId);
        if (Gate::denies('update', $ep)) {
            abort(403);
        }

        $sudo = app(SudoModeService::class);
        if (! $sudo->isActive()) {
            if ($this->sudoPassword === '' || ! $sudo->confirm(Auth::user(), $this->sudoPassword)) {
                $this->addError('sudoPassword', 'Verifikasi password (Sudo Mode) wajib valid untuk merotasi signing secret.');

                return;
            }
        }

        $this->revealedSecret = app(WebhookDispatcherService::class)->rotateSecret($ep, Auth::user());
        $this->closeRotateModal();
        $this->dispatch('sweet-alert', icon: 'success', title: 'Secret Dirotasi', text: 'Signing secret baru telah dibuat. Segera perbarui pada receiver eksternal Anda.');
    }

    public function sendPing(int $id): void
    {
        $ep = WebhookEndpoint::query()->findOrFail($id);
        if (Gate::denies('update', $ep)) {
            abort(403);
        }

        $delivery = WebhookDelivery::query()->create([
            'webhook_endpoint_id' => $ep->id,
            'delivery_uuid' => (string) Str::uuid(),
            'event' => 'webhook.ping',
            'payload' => [
                'event' => 'webhook.ping',
                'message' => 'Test ping from ProjectStarter Webhooks Hub',
                'occurred_at' => now()->toIso8601String(),
            ],
            'status' => WebhookDelivery::STATUS_PENDING,
            'attempts' => 0,
        ]);

        DeliverWebhookJob::dispatch($delivery->id);
        $this->dispatch('sweet-alert', icon: 'success', title: 'Ping Dikirim', text: "Event webhook.ping telah dijadwalkan ke '{$ep->name}'.");
    }

    public function replayDelivery(int $deliveryId): void
    {
        $delivery = WebhookDelivery::with('endpoint')->findOrFail($deliveryId);
        if ($delivery->endpoint && Gate::denies('update', $delivery->endpoint)) {
            abort(403);
        }

        app(WebhookDispatcherService::class)->replay($delivery, Auth::user());
        $this->dispatch('sweet-alert', icon: 'success', title: 'Replay Dijadwalkan', text: 'Pengiriman ulang webhook telah dimasukkan ke antrean.');
    }

    public function deleteEndpoint(int $id): void
    {
        $ep = WebhookEndpoint::query()->findOrFail($id);
        if (Gate::denies('delete', $ep)) {
            abort(403);
        }

        $name = $ep->name;
        $ep->delete();
        $this->dispatch('sweet-alert', icon: 'success', title: 'Endpoint Dihapus', text: "Endpoint '{$name}' telah dihapus.");
    }

    public function search()
    {
        if ($this->activeTab === 'deliveries') {
            return WebhookDelivery::query()->with('endpoint')->orderByDesc('created_at');
        }

        $query = WebhookEndpoint::query()->withCount('deliveries');
        if ($this->search !== '') {
            $likeOp = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $term = "%{$this->search}%";
            $query->where(static function ($q) use ($likeOp, $term): void {
                $q->where('name', $likeOp, $term)->orWhere('url', $likeOp, $term);
            });
        }

        return $query->orderByDesc('created_at');
    }

    public function render()
    {
        $hasTables = Schema::hasTable('webhook_endpoints') && Schema::hasTable('webhook_deliveries');
        $stats = ['endpoints' => 0, 'active' => 0, 'delivered' => 0, 'failed' => 0];
        $records = null;

        if ($this->readyToLoad && $hasTables) {
            $stats['endpoints'] = (int) WebhookEndpoint::query()->count();
            $stats['active'] = (int) WebhookEndpoint::query()->where('is_active', true)->count();
            $stats['delivered'] = (int) WebhookDelivery::query()->where('status', WebhookDelivery::STATUS_DELIVERED)->count();
            $stats['failed'] = (int) WebhookDelivery::query()->where('status', WebhookDelivery::STATUS_FAILED)->count();

            $records = $this->search()->paginate($this->perPage);
        }

        return view('livewire.extensions.webhooks.webhook-manager', [
            'records' => $records,
            'stats' => $stats,
            'availableEvents' => WebhookDispatcherService::AVAILABLE_EVENTS,
            'canManage' => Gate::allows('create', WebhookEndpoint::class),
            'sudoActive' => app(SudoModeService::class)->isActive(),
        ])->layout('layouts.base')->layoutData(['title' => 'Outbound Webhooks Hub']);
    }
}
