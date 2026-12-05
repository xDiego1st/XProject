<?php

declare(strict_types=1);

namespace App\Platform\Notification\Channels;

use App\Models\WebSettings;
use App\Platform\Contracts\NotificationChannelContract;
use Illuminate\Support\Facades\Log;
use Throwable;
use WaIntegration\Laravel\Facades\WhatsApp;
use WaIntegration\Laravel\Services\WhatsAppClient;

class WhatsAppChannel implements NotificationChannelContract
{
    public function channelKey(): string
    {
        return 'whatsapp';
    }

    public static function normalizePhone(?string $phone): ?string
    {
        if ($phone === null || trim($phone) === '') {
            return null;
        }

        $digits = preg_replace('/[^0-9]/', '', $phone) ?? '';
        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (! str_starts_with($digits, '62')) {
            $digits = '62'.$digits;
        }

        return strlen($digits) >= 9 ? $digits : null;
    }

    public static function maskPhone(?string $phone): ?string
    {
        if ($phone === null || trim($phone) === '') {
            return null;
        }

        $clean = preg_replace('/\s+/', '', trim($phone)) ?? '';
        $len = strlen($clean);
        if ($len <= 4) {
            return str_repeat('*', $len);
        }

        return substr($clean, 0, 4).str_repeat('*', max(2, $len - 7)).substr($clean, -3);
    }

    /**
     * @param  array<string, mixed>|object  $payload
     * @return array{status: string, external_id: string|null, error: string|null, metadata: array<string, mixed>}
     */
    public function send(array|object $payload): array
    {
        $data = is_array($payload) ? $payload : (array) $payload;

        $globallyEnabled = filter_var(
            WebSettings::get('wa.is_globally_enabled', config('wa-notifications.enabled', true)),
            FILTER_VALIDATE_BOOLEAN
        );

        if (! $globallyEnabled) {
            return [
                'status' => 'skipped',
                'external_id' => null,
                'error' => 'WhatsApp notifications are globally disabled.',
                'metadata' => ['reason' => 'globally_disabled'],
            ];
        }

        $apiKey = trim((string) (config('waku.api_key') ?? config('whatsapp.api_key') ?? ''));
        $appId = trim((string) (config('waku.app_id') ?? config('whatsapp.app_id') ?? ''));

        if ($apiKey === '' || $appId === '') {
            Log::info('[WAKU] WhatsApp skipped: WAKU API credentials are not configured.');

            return [
                'status' => 'skipped',
                'external_id' => null,
                'error' => 'WAKU API key or App ID is not configured.',
                'metadata' => ['reason' => 'missing_credentials'],
            ];
        }

        $normalizedPhone = self::normalizePhone(isset($data['phone']) ? (string) $data['phone'] : null);
        if ($normalizedPhone === null) {
            return [
                'status' => 'skipped',
                'external_id' => null,
                'error' => 'Recipient phone number is missing or invalid.',
                'metadata' => ['reason' => 'invalid_phone'],
            ];
        }

        $message = trim((string) ($data['wa_body'] ?? $data['body'] ?? ''));
        if ($message === '') {
            return [
                'status' => 'skipped',
                'external_id' => null,
                'error' => 'WhatsApp message body is empty.',
                'metadata' => ['reason' => 'empty_body'],
            ];
        }

        // In testing environment, gracefully skip unless WhatsApp facade is replaced with a test double or override enabled.
        $facadeRoot = WhatsApp::getFacadeRoot();
        $isCustomTestDouble = is_object($facadeRoot)
            && get_class($facadeRoot) !== WhatsAppClient::class;
        if (app()->environment('testing') && ! $isCustomTestDouble && ! (bool) config('waku.allow_in_testing', false)) {
            return [
                'status' => 'skipped',
                'external_id' => null,
                'error' => 'WhatsApp delivery skipped in testing environment.',
                'metadata' => ['reason' => 'testing_env'],
            ];
        }

        $idempotencyKey = isset($data['idempotency_key']) ? (string) $data['idempotency_key'] : null;
        $sessionId = isset($data['session_id']) ? (string) $data['session_id'] : null;
        $documentUrl = isset($data['document_url']) ? trim((string) $data['document_url']) : '';

        try {
            $response = $documentUrl !== ''
                ? WhatsApp::sendDocument($normalizedPhone, $documentUrl, $message, $sessionId)
                : WhatsApp::send($normalizedPhone, $message, $sessionId, $idempotencyKey);

            if ($response->isSuccessful()) {
                return [
                    'status' => 'sent',
                    'external_id' => $response->messageId() ?? $response->providerId(),
                    'error' => null,
                    'metadata' => [
                        'provider' => 'waku',
                        'recipient_masked' => self::maskPhone($normalizedPhone),
                    ],
                ];
            }

            $errorMsg = (string) ($response->error() ?: 'Unknown WAKU gateway error');
            $lowerError = strtolower($errorMsg);

            if (
                str_contains($lowerError, 'credentials missing')
                || str_contains($lowerError, 'session')
                || str_contains($lowerError, 'disconnected')
                || str_contains($lowerError, 'not connected')
            ) {
                Log::warning('[WAKU] WhatsApp delivery skipped due to gateway/session state.', [
                    'recipient_masked' => self::maskPhone($normalizedPhone),
                    'status_code' => $response->statusCode(),
                ]);

                return [
                    'status' => 'skipped',
                    'external_id' => null,
                    'error' => $errorMsg,
                    'metadata' => ['reason' => 'session_unavailable', 'status_code' => $response->statusCode()],
                ];
            }

            return [
                'status' => 'failed',
                'external_id' => null,
                'error' => $errorMsg,
                'metadata' => ['status_code' => $response->statusCode()],
            ];
        } catch (Throwable $e) {
            Log::warning('[WAKU] WhatsApp delivery exception.', [
                'recipient_masked' => self::maskPhone($normalizedPhone),
                'error' => $e->getMessage(),
            ]);

            return [
                'status' => 'failed',
                'external_id' => null,
                'error' => $e->getMessage(),
                'metadata' => [],
            ];
        }
    }
}
