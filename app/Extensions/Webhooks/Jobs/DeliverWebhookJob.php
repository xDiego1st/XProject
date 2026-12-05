<?php

declare(strict_types=1);

namespace App\Extensions\Webhooks\Jobs;

use App\Extensions\Webhooks\Models\WebhookDelivery;
use App\Extensions\Webhooks\Services\WebhookDispatcherService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class DeliverWebhookJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 5;

    /** @var array<int, int> */
    public array $backoff = [15, 60, 300, 900, 3600];

    public function __construct(
        public readonly int $deliveryId,
    ) {}

    public function handle(WebhookDispatcherService $dispatcher): void
    {
        $delivery = WebhookDelivery::with('endpoint')->find($this->deliveryId);
        if (! $delivery instanceof WebhookDelivery) {
            return;
        }

        if ($delivery->status === WebhookDelivery::STATUS_DELIVERED) {
            return;
        }

        $result = $dispatcher->deliver($delivery);

        if ($result->status === WebhookDelivery::STATUS_RETRYING) {
            $attemptIndex = max(0, min(count($this->backoff) - 1, $result->attempts - 1));
            $delay = $this->backoff[$attemptIndex];
            $result->update(['next_retry_at' => now()->addSeconds($delay)]);
            $this->release($delay);
        }
    }
}
