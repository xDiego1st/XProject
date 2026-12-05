<?php

declare(strict_types=1);

namespace App\Platform\Notification;

use App\Models\NotificationDelivery;
use App\Models\NotificationTemplate;
use App\Models\User;
use App\Platform\Contracts\NotificationChannelContract;
use App\Platform\Notification\Channels\BroadcastChannel;
use App\Platform\Notification\Channels\InAppChannel;
use App\Platform\Notification\Channels\MailChannel;
use App\Platform\Notification\Channels\WhatsAppChannel;
use App\Platform\Notification\Jobs\DispatchNotificationDeliveryJob;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Throwable;

class NotificationOrchestrator
{
    /**
     * @var array<string, NotificationChannelContract>
     */
    protected array $channels = [];

    public function __construct(
        protected UserPreferenceResolver $preferenceResolver,
        protected TemplateRenderer $templateRenderer,
        ?InAppChannel $inAppChannel = null,
        ?MailChannel $mailChannel = null,
        ?WhatsAppChannel $whatsAppChannel = null,
        ?BroadcastChannel $broadcastChannel = null,
    ) {
        $this->registerChannel($inAppChannel ?? new InAppChannel);
        $this->registerChannel($mailChannel ?? new MailChannel);
        $this->registerChannel($whatsAppChannel ?? new WhatsAppChannel);
        $this->registerChannel($broadcastChannel ?? new BroadcastChannel);
    }

    public function registerChannel(NotificationChannelContract $channel): void
    {
        $this->channels[$this->normalizeChannel($channel->channelKey())] = $channel;
    }

    public function channel(string $channelKey): ?NotificationChannelContract
    {
        return $this->channels[$this->normalizeChannel($channelKey)] ?? null;
    }

    /**
     * Send notification across one or more channels with afterCommit safety,
     * SHA-256 idempotency deduplication, and preference resolution.
     *
     * @param  User|iterable<int, User>  $recipients
     * @param  array<string, mixed>  $data
     * @param  array<int, string>  $channels
     * @return array<int, array{user_id: int, channel: string, status: string, delivery_id: int|null, idempotency_key: string}>
     */
    public function send(
        User|iterable $recipients,
        string $eventOrTemplateKey,
        array $data = [],
        array $channels = [],
        ?object $subject = null,
        ?string $idempotencyKey = null,
        ?int $campaignId = null,
        bool $sync = false,
    ): array {
        $template = NotificationTemplate::findActiveByEvent($eventOrTemplateKey);
        if ($template !== null && ! $template->is_active) {
            return [];
        }

        $category = $this->preferenceResolver->normalizeCategory(
            (string) ($data['category'] ?? $template?->category ?? 'general')
        );

        $resolvedChannels = $this->resolveTargetChannels($channels, $template);
        if ($resolvedChannels === []) {
            return [];
        }

        $userList = $recipients instanceof User ? [$recipients] : $recipients;
        $results = [];

        foreach ($userList as $user) {
            if (! $user instanceof User) {
                continue;
            }

            $rendered = $this->templateRenderer->render($template, $user, $data);

            foreach ($resolvedChannels as $channelKey) {
                $channel = $this->channel($channelKey);
                if ($channel === null) {
                    continue;
                }

                $computedIdempotencyKey = $this->buildIdempotencyKey(
                    eventKey: $eventOrTemplateKey,
                    user: $user,
                    channel: $channelKey,
                    subject: $subject,
                    data: $data,
                    callerKey: $idempotencyKey,
                    campaignId: $campaignId,
                );

                $existing = NotificationDelivery::query()
                    ->where('idempotency_key', $computedIdempotencyKey)
                    ->first();

                if ($existing !== null && in_array($existing->status, [
                    NotificationDelivery::STATUS_SENT,
                    NotificationDelivery::STATUS_PENDING,
                    NotificationDelivery::STATUS_SKIPPED,
                ], true)) {
                    $results[] = [
                        'user_id' => (int) $user->id,
                        'channel' => $channelKey,
                        'status' => 'deduplicated',
                        'delivery_id' => (int) $existing->id,
                        'idempotency_key' => $computedIdempotencyKey,
                    ];

                    continue;
                }

                if (! $this->preferenceResolver->isChannelEnabled($user, $category, $channelKey)) {
                    $delivery = $existing ?? NotificationDelivery::create([
                        'campaign_id' => $campaignId,
                        'user_id' => $user->id,
                        'subject_type' => $subject ? get_class($subject) : null,
                        'subject_id' => $this->resolveSubjectId($subject),
                        'channel' => $channelKey,
                        'recipient_masked' => $this->maskRecipient($user, $channelKey),
                        'template_key' => $template?->key ?? $eventOrTemplateKey,
                        'idempotency_key' => $computedIdempotencyKey,
                        'status' => NotificationDelivery::STATUS_SKIPPED,
                        'attempts' => 0,
                        'error_message' => 'Skipped due to user notification preference.',
                    ]);

                    $results[] = [
                        'user_id' => (int) $user->id,
                        'channel' => $channelKey,
                        'status' => NotificationDelivery::STATUS_SKIPPED,
                        'delivery_id' => (int) $delivery->id,
                        'idempotency_key' => $computedIdempotencyKey,
                    ];

                    continue;
                }

                if ($existing !== null) {
                    $existing->update([
                        'status' => NotificationDelivery::STATUS_PENDING,
                        'error_message' => null,
                    ]);
                    $delivery = $existing;
                } else {
                    $delivery = NotificationDelivery::create([
                        'campaign_id' => $campaignId,
                        'user_id' => $user->id,
                        'subject_type' => $subject ? get_class($subject) : null,
                        'subject_id' => $this->resolveSubjectId($subject),
                        'channel' => $channelKey,
                        'recipient_masked' => $this->maskRecipient($user, $channelKey),
                        'template_key' => $template?->key ?? $eventOrTemplateKey,
                        'idempotency_key' => $computedIdempotencyKey,
                        'status' => NotificationDelivery::STATUS_PENDING,
                        'attempts' => 0,
                    ]);
                }

                $channelPayload = [
                    'user_id' => (int) $user->id,
                    'recipient_name' => (string) $user->name,
                    'email' => (string) ($user->email ?? ''),
                    'phone' => (string) ($user->phone_e164 ?? $user->phone ?? ''),
                    'category' => $category,
                    'type' => (string) ($data['type'] ?? 'user'),
                    'title' => $rendered['title'],
                    'body' => $rendered['body'],
                    'action_url' => $rendered['action_url'],
                    'email_subject' => $rendered['email_subject'],
                    'email_body' => $rendered['email_body'],
                    'wa_body' => $rendered['wa_body'],
                    'document_url' => $data['document_url'] ?? null,
                    'session_id' => $data['session_id'] ?? null,
                    'idempotency_key' => $computedIdempotencyKey,
                    'extra' => is_array($data['extra'] ?? null) ? $data['extra'] : [],
                ];

                $deliveryId = (int) $delivery->id;

                DB::afterCommit(function () use ($deliveryId, $channelPayload, $sync): void {
                    if ($sync) {
                        $freshDelivery = NotificationDelivery::find($deliveryId);
                        if ($freshDelivery !== null) {
                            $this->deliverRecord($freshDelivery, $channelPayload);
                        }

                        return;
                    }

                    DispatchNotificationDeliveryJob::dispatch($deliveryId, $channelPayload);
                });

                $results[] = [
                    'user_id' => (int) $user->id,
                    'channel' => $channelKey,
                    'status' => NotificationDelivery::STATUS_PENDING,
                    'delivery_id' => $deliveryId,
                    'idempotency_key' => $computedIdempotencyKey,
                ];
            }
        }

        return $results;
    }

    /**
     * Execute a single NotificationDelivery record against its channel driver.
     *
     * @param  array<string, mixed>  $channelPayload
     */
    public function deliverRecord(
        NotificationDelivery $delivery,
        array $channelPayload,
        bool $rethrowOnFailure = false
    ): NotificationDelivery {
        $channel = $this->channel($delivery->channel);
        if ($channel === null) {
            $delivery->update([
                'status' => NotificationDelivery::STATUS_FAILED,
                'attempts' => $delivery->attempts + 1,
                'error_message' => "Notification channel '{$delivery->channel}' is not registered.",
            ]);

            return $delivery;
        }

        $delivery->attempts = $delivery->attempts + 1;

        try {
            $outcome = $channel->send($channelPayload);
            $status = (string) ($outcome['status'] ?? NotificationDelivery::STATUS_FAILED);

            $notificationId = $delivery->notification_id;
            if ($delivery->channel === NotificationDelivery::CHANNEL_IN_APP && isset($outcome['metadata']['notification_id'])) {
                $notificationId = (int) $outcome['metadata']['notification_id'];
            }

            if ($rethrowOnFailure && $status === NotificationDelivery::STATUS_FAILED) {
                $errorMsg = isset($outcome['error']) ? $this->sanitizeError((string) $outcome['error']) : 'Notification delivery failed.';
                $delivery->forceFill([
                    'notification_id' => $notificationId,
                    'status' => NotificationDelivery::STATUS_PENDING,
                    'error_message' => $errorMsg,
                ])->save();

                throw new \RuntimeException($errorMsg);
            }

            $delivery->forceFill([
                'notification_id' => $notificationId,
                'status' => $status,
                'error_message' => isset($outcome['error']) ? $this->sanitizeError((string) $outcome['error']) : null,
                'sent_at' => $status === NotificationDelivery::STATUS_SENT ? now() : $delivery->sent_at,
            ])->save();
        } catch (Throwable $e) {
            if ($rethrowOnFailure) {
                $delivery->forceFill([
                    'status' => NotificationDelivery::STATUS_PENDING,
                    'error_message' => $this->sanitizeError($e->getMessage()),
                ])->save();

                throw $e;
            }

            $delivery->forceFill([
                'status' => NotificationDelivery::STATUS_FAILED,
                'error_message' => $this->sanitizeError($e->getMessage()),
            ])->save();
        }

        return $delivery;
    }

    public function buildIdempotencyKey(
        string $eventKey,
        User $user,
        string $channel,
        ?object $subject = null,
        array $data = [],
        ?string $callerKey = null,
        ?int $campaignId = null,
    ): string {
        if ($callerKey !== null && trim($callerKey) !== '') {
            $base = trim($callerKey);
        } elseif ($subject !== null) {
            $base = $eventKey.'|'.get_class($subject).'|'.($this->resolveSubjectId($subject) ?? '0');
        } else {
            $base = $eventKey.'|'.sha1((string) json_encode($data));
        }

        return hash('sha256', implode('|', [
            $base,
            'u:'.$user->id,
            'c:'.$this->normalizeChannel($channel),
            'camp:'.($campaignId ?? 0),
        ]));
    }

    /**
     * @param  array<int, string>  $explicitChannels
     * @return array<int, string>
     */
    protected function resolveTargetChannels(array $explicitChannels, ?NotificationTemplate $template): array
    {
        $raw = $explicitChannels !== [] ? $explicitChannels : ($template?->resolvedChannels() ?: ['in_app']);
        $normalized = [];

        foreach ($raw as $ch) {
            $key = $this->normalizeChannel((string) $ch);
            if ($key !== '' && ! in_array($key, $normalized, true)) {
                $normalized[] = $key;
            }
        }

        return $normalized;
    }

    protected function normalizeChannel(string $channel): string
    {
        return $this->preferenceResolver->normalizeChannel($channel);
    }

    protected function resolveSubjectId(?object $subject): ?string
    {
        if ($subject === null) {
            return null;
        }

        if ($subject instanceof Model) {
            $key = $subject->getKey();

            return $key !== null ? (string) $key : null;
        }

        if (property_exists($subject, 'id')) {
            return (string) $subject->id;
        }

        return null;
    }

    protected function maskRecipient(User $user, string $channel): ?string
    {
        if ($channel === 'whatsapp') {
            return WhatsAppChannel::maskPhone($user->phone_e164 ?? $user->phone ?? null);
        }

        if ($channel === 'email' && ! empty($user->email)) {
            $email = (string) $user->email;
            [$local, $domain] = array_pad(explode('@', $email, 2), 2, '');
            if ($local === '' || $domain === '') {
                return '***';
            }
            $prefix = substr($local, 0, min(2, strlen($local)));

            return $prefix.str_repeat('*', max(3, strlen($local) - 2)).'@'.$domain;
        }

        return 'user:#'.$user->id;
    }

    protected function sanitizeError(string $message): string
    {
        // Redact bearer tokens, api keys, and phone numbers in stored error excerpts
        $redacted = (string) preg_replace('/(Bearer\s+[A-Za-z0-9\-._~+\/]+=*)/i', 'Bearer [REDACTED]', $message);
        $redacted = (string) preg_replace('/(\b(?:62|08)\d{7,12}\b)/', '[PHONE_REDACTED]', $redacted);

        return mb_substr($redacted, 0, 1000);
    }
}
