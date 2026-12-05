<?php

declare(strict_types=1);

namespace App\Platform\Notification\Channels;

use App\Models\Notification;
use App\Platform\Contracts\NotificationChannelContract;
use Throwable;

class InAppChannel implements NotificationChannelContract
{
    public function channelKey(): string
    {
        return 'in_app';
    }

    /**
     * @param  array<string, mixed>|object  $payload
     * @return array{status: string, external_id: string|null, error: string|null, metadata: array<string, mixed>}
     */
    public function send(array|object $payload): array
    {
        $data = is_array($payload) ? $payload : (array) $payload;
        $userId = isset($data['user_id']) ? (int) $data['user_id'] : null;

        if (! $userId) {
            return [
                'status' => 'skipped',
                'external_id' => null,
                'error' => 'User ID is required for in-app notification.',
                'metadata' => [],
            ];
        }

        try {
            $safeUrl = Notification::resolveSafeRedirectUrl(
                isset($data['action_url']) ? (string) $data['action_url'] : null,
                '#'
            );

            $notification = Notification::create([
                'user_id' => $userId,
                'type' => (string) ($data['type'] ?? 'user'),
                'category' => (string) ($data['category'] ?? 'general'),
                'title' => (string) ($data['title'] ?? 'Notifikasi'),
                'body' => (string) ($data['body'] ?? ''),
                'action_url' => $safeUrl,
                'is_read' => false,
            ]);

            return [
                'status' => 'sent',
                'external_id' => (string) $notification->id,
                'error' => null,
                'metadata' => ['notification_id' => $notification->id],
            ];
        } catch (Throwable $e) {
            return [
                'status' => 'failed',
                'external_id' => null,
                'error' => $e->getMessage(),
                'metadata' => [],
            ];
        }
    }
}
