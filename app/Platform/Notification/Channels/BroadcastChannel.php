<?php

declare(strict_types=1);

namespace App\Platform\Notification\Channels;

use App\Events\UserNotificationBroadcasted;
use App\Models\Notification;
use App\Platform\Contracts\NotificationChannelContract;
use Illuminate\Support\Facades\Log;
use Throwable;

class BroadcastChannel implements NotificationChannelContract
{
    public function channelKey(): string
    {
        return 'broadcast';
    }

    /**
     * @param  array<string, mixed>|object  $payload
     * @return array{status: string, external_id: string|null, error: string|null, metadata: array<string, mixed>}
     */
    public function send(array|object $payload): array
    {
        $data = is_array($payload) ? $payload : (array) $payload;
        $userId = isset($data['user_id']) ? (int) $data['user_id'] : 0;

        if ($userId <= 0) {
            return [
                'status' => 'skipped',
                'external_id' => null,
                'error' => 'User ID is required for private channel broadcast.',
                'metadata' => [],
            ];
        }

        try {
            $safeUrl = Notification::resolveSafeRedirectUrl(
                isset($data['action_url']) ? (string) $data['action_url'] : null,
                '#'
            );

            event(new UserNotificationBroadcasted(
                userId: $userId,
                title: (string) ($data['title'] ?? 'Notifikasi'),
                body: (string) ($data['body'] ?? ''),
                category: (string) ($data['category'] ?? 'general'),
                actionUrl: $safeUrl,
                notificationId: isset($data['notification_id']) ? (int) $data['notification_id'] : null,
                payload: is_array($data['extra'] ?? null) ? $data['extra'] : [],
            ));

            return [
                'status' => 'sent',
                'external_id' => "App.Models.User.{$userId}",
                'error' => null,
                'metadata' => [
                    'driver' => (string) config('broadcasting.default', 'null'),
                    'channel' => "App.Models.User.{$userId}",
                ],
            ];
        } catch (Throwable $e) {
            Log::warning('[BroadcastChannel] Broadcast event failed gracefully.', [
                'user_id' => $userId,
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
