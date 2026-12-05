<?php

namespace App\Jobs;

use App\Platform\Notification\Channels\WhatsAppChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use WaIntegration\Laravel\Facades\WhatsApp;

class SendWhatsAppMessage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    // === KONFIG RE-TRY ===
    public int $tries = 3;

    public int $timeout = 30;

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

    public function handle(): void
    {
        try {
            // Normalisasi nomor telepon
            $phone = preg_replace('/[^0-9]/', '', $this->phone);
            if (str_starts_with($phone, '0')) {
                $phone = '62'.substr($phone, 1);
            } elseif (! str_starts_with($phone, '62')) {
                $phone = '62'.$phone;
            }

            if ($this->filePath && is_file($this->filePath)) {
                $resp = WhatsApp::sendDocument($phone, $this->filePath, $this->message);
            } else {
                $resp = WhatsApp::send($phone, $this->message);
            }

            $maskedPhone = WhatsAppChannel::maskPhone($phone) ?? '***';

            if (! $resp->isSuccessful()) {
                $errMsg = $resp->error() ?: 'Unknown WA error';
                if (str_contains(strtolower($errMsg), 'session') || str_contains(strtolower($errMsg), 'disconnected')) {
                    Log::warning("[WA Message] Sesi WhatsApp belum terhubung. Pesan ke {$maskedPhone} ditunda: {$errMsg}");

                    return;
                }
                throw new \RuntimeException("WA Gateway error: {$errMsg}");
            }

            Log::info('WA terkirim via WhatsApp Gateway', ['phone_masked' => $maskedPhone]);
        } catch (\Throwable $e) {
            if ($this->attempts() >= $this->tries) {
                Log::warning('Gagal kirim WA setelah retry maksimal: '.$e->getMessage());

                return;
            }
            throw $e;
        }
    }

    public function failed(\Throwable $e): void
    {
        Log::error('Gagal kirim WA setelah retry maksimal.', [
            'phone_masked' => WhatsAppChannel::maskPhone($this->phone),
            'err' => $e->getMessage(),
        ]);
    }
}
