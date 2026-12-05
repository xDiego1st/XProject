<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\User;
use App\Platform\Notification\Channels\WhatsAppChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Queued WhatsApp message sender delegating uniformly to canonical WhatsAppChannel.
 */
class SendWhatsAppMessage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 30;

    /**
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [30, 60, 120];
    }

    public function __construct(
        public string $phone,
        public string $message,
        public ?string $filePath = null
    ) {
        $this->onQueue('notifications');
    }

    public function handle(WhatsAppChannel $channel): void
    {
        $normalized = WhatsAppChannel::normalizePhone($this->phone);
        if ($normalized === null) {
            Log::warning('[WA Message] Nomor telepon tujuan tidak valid, pengiriman dibatalkan.');

            return;
        }

        $maskedPhone = WhatsAppChannel::maskPhone($normalized) ?? '***';
        $payload = [
            'phone' => $normalized,
            'wa_body' => $this->message,
        ];

        if ($this->filePath !== null && $this->filePath !== '' && is_file($this->filePath)) {
            $payload['document_url'] = $this->filePath;
        }

        try {
            $result = $channel->send(new User, $payload);
            $status = (string) ($result['status'] ?? 'failed');

            if ($status === 'sent') {
                Log::info('WA terkirim via canonical WhatsAppChannel', ['phone_masked' => $maskedPhone]);

                return;
            }

            if ($status === 'skipped') {
                Log::info('[WA Message] Pengiriman WA dilewati', [
                    'phone_masked' => $maskedPhone,
                    'reason' => $result['metadata']['reason'] ?? ($result['error'] ?? 'skipped'),
                ]);

                return;
            }

            throw new RuntimeException('WA Gateway error: '.((string) ($result['error'] ?? 'Unknown WA error')));
        } catch (Throwable $e) {
            if ($this->attempts() >= $this->tries) {
                Log::warning('Gagal kirim WA setelah retry maksimal: '.$e->getMessage(), [
                    'phone_masked' => $maskedPhone,
                ]);

                return;
            }
            throw $e;
        }
    }

    public function failed(Throwable $e): void
    {
        Log::error('Gagal kirim WA setelah retry maksimal.', [
            'phone_masked' => WhatsAppChannel::maskPhone($this->phone),
            'err' => $e->getMessage(),
        ]);
    }
}
