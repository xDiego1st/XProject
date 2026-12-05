<?php

declare(strict_types=1);

namespace App\Platform\Notification\Jobs;

use App\Models\NotificationDelivery;
use App\Platform\Notification\NotificationOrchestrator;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class DispatchNotificationDeliveryJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 60;

    /**
     * @param  array<string, mixed>  $channelPayload
     */
    public function __construct(
        public int $deliveryId,
        public array $channelPayload,
    ) {
        $this->onQueue((string) config('platform.notifications.queue', 'notifications'));
    }

    /**
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [15, 45, 90];
    }

    public function handle(NotificationOrchestrator $orchestrator): void
    {
        $delivery = NotificationDelivery::find($this->deliveryId);
        if (! $delivery) {
            return;
        }

        // Idempotent guard: never re-send deliveries already sent or skipped
        if (in_array($delivery->status, [NotificationDelivery::STATUS_SENT, NotificationDelivery::STATUS_SKIPPED], true)) {
            return;
        }

        // Allow Laravel queue retries ($tries = 3, backoff [15, 45, 90]) on transient delivery failure
        $shouldRetry = $this->attempts() < $this->tries;
        $orchestrator->deliverRecord($delivery, $this->channelPayload, rethrowOnFailure: $shouldRetry);
    }

    public function failed(\Throwable $e): void
    {
        $delivery = NotificationDelivery::find($this->deliveryId);
        if (! $delivery || in_array($delivery->status, [NotificationDelivery::STATUS_SENT, NotificationDelivery::STATUS_SKIPPED], true)) {
            return;
        }

        $delivery->forceFill([
            'status' => NotificationDelivery::STATUS_FAILED,
            'error_message' => mb_substr($e->getMessage(), 0, 500),
        ])->save();
    }
}
