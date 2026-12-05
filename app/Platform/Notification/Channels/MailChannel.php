<?php

declare(strict_types=1);

namespace App\Platform\Notification\Channels;

use App\Platform\Contracts\NotificationChannelContract;
use App\Platform\Notification\Mail\PlatformNotificationMail;
use Illuminate\Support\Facades\Mail;
use Throwable;

class MailChannel implements NotificationChannelContract
{
    public function channelKey(): string
    {
        return 'email';
    }

    /**
     * @param  array<string, mixed>|object  $payload
     * @return array{status: string, external_id: string|null, error: string|null, metadata: array<string, mixed>}
     */
    public function send(array|object $payload): array
    {
        $data = is_array($payload) ? $payload : (array) $payload;
        $email = trim((string) ($data['email'] ?? ''));

        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return [
                'status' => 'skipped',
                'external_id' => null,
                'error' => 'Recipient email is missing or invalid.',
                'metadata' => [],
            ];
        }

        $subject = (string) ($data['email_subject'] ?? $data['title'] ?? 'Notifikasi Sistem');
        $body = (string) ($data['email_body'] ?? $data['body'] ?? '');
        $actionUrl = (string) ($data['action_url'] ?? '#');
        $recipientName = isset($data['recipient_name']) ? (string) $data['recipient_name'] : null;

        try {
            Mail::to($email)->send(new PlatformNotificationMail(
                mailSubject: $subject,
                mailBody: $body,
                actionUrl: $actionUrl,
                recipientName: $recipientName,
            ));

            return [
                'status' => 'sent',
                'external_id' => null,
                'error' => null,
                'metadata' => [],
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
