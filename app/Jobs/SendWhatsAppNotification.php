<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Platform\Notification\Channels\WhatsAppChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class SendWhatsAppNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 30;

    public function __construct(
        public string $phone,
        public string $message,
        public string $event = 'custom',
        public ?string $referenceId = null
    ) {
        $this->onQueue((string) config('platform.notifications.queue', config('wa-notifications.settings.queue', 'notifications')));
        $this->tries = (int) config('wa-notifications.settings.max_retries', 3);
    }

    /**
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return (array) config('wa-notifications.settings.retry_delays', [30, 60, 120]);
    }

    public static function normalizePhone(?string $phone): ?string
    {
        return WhatsAppChannel::normalizePhone($phone);
    }

    public function handle(WhatsAppChannel $whatsAppChannel): void
    {
        $result = $whatsAppChannel->send([
            'phone' => $this->phone,
            'wa_body' => $this->message,
            'idempotency_key' => $this->referenceId,
        ]);

        $masked = WhatsAppChannel::maskPhone($this->phone);

        if ($result['status'] === 'sent') {
            Log::info("[WA Notif] Berhasil terkirim ke {$masked} [Event: {$this->event}] [Ref: {$this->referenceId}]");

            return;
        }

        if ($result['status'] === 'skipped') {
            Log::info("[WA Notif] Pengiriman WA dilewati untuk {$masked} [Event: {$this->event}]: ".($result['error'] ?? 'skipped'));

            return;
        }

        throw new RuntimeException('WA Gateway error: '.($result['error'] ?? 'Unknown error'));
    }

    public function failed(?Throwable $exception): void
    {
        $masked = WhatsAppChannel::maskPhone($this->phone);
        Log::error("[WA Notif] Gagal permanen mengirim WA ke {$masked} untuk event '{$this->event}' [Ref: {$this->referenceId}]: ".($exception ? $exception->getMessage() : 'Unknown'));
    }
}
