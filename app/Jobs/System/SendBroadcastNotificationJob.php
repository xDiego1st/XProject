<?php

declare(strict_types=1);

namespace App\Jobs\System;

use App\Models\User;
use App\Platform\Notification\NotificationOrchestrator;
use App\Platform\TaskQueue\TrackedJob;

class SendBroadcastNotificationJob extends TrackedJob
{
    public string $title;

    public string $message;

    public ?string $targetRole;

    /**
     * @var array<int, string>
     */
    public array $channels;

    public int $tries = 2;

    public int $timeout = 1200;

    /**
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [30, 60];
    }

    /**
     * @param  array<int, string>  $channels
     * @param  array<string, mixed>  $meta
     */
    public function __construct(
        string $title,
        string $message,
        ?string $targetRole,
        array $channels,
        string $token,
        array $meta = []
    ) {
        $this->title = $title;
        $this->message = $message;
        $this->targetRole = $targetRole;
        $this->channels = $channels;

        parent::__construct($token, $meta);
        $this->onQueue((string) config('platform.notifications.queue', 'notifications'));
    }

    public function handle(NotificationOrchestrator $orchestrator): void
    {
        $query = User::query()->where('status_account', 1);
        if ($this->targetRole && $this->targetRole !== 'all') {
            $query->role($this->targetRole);
        }

        $totalUsers = $query->count();
        if ($totalUsers === 0) {
            $this->progressInit($this->token, 1, ['message' => 'Tidak ada pengguna yang cocok dengan target pengiriman.']);
            $this->progressDone($this->token, 'Tidak ada pengguna yang cocok dengan target pengiriman.');

            return;
        }

        $this->progressInit($this->token, $totalUsers, ['message' => 'Memulai pengiriman broadcast...']);

        $normalizedChannels = array_values(array_unique(array_map(
            static fn (string $ch): string => match (strtolower(trim($ch))) {
                'wa' => 'whatsapp',
                'mail' => 'email',
                default => strtolower(trim($ch)),
            },
            $this->channels
        )));

        $processed = 0;

        $query->chunkById(200, function ($users) use ($orchestrator, $normalizedChannels, &$processed, $totalUsers): void {
            foreach ($users as $user) {
                $this->checkCancelled();

                $orchestrator->send(
                    recipients: $user,
                    eventOrTemplateKey: 'system.broadcast',
                    data: [
                        'category' => 'system_announcement',
                        'type' => 'system',
                        'title' => $this->title,
                        'body' => $this->message,
                        'email_subject' => $this->title,
                        'email_body' => $this->message,
                        'wa_body' => "*{$this->title}*\n\n{$this->message}",
                        'action_url' => '#',
                    ],
                    channels: $normalizedChannels,
                    idempotencyKey: "broadcast:{$this->token}",
                    sync: true,
                );

                $processed++;
                if ($processed % 25 === 0) {
                    $this->progressTick($this->token, 25, "Memproses pengguna ke-{$processed} dari {$totalUsers}");
                }
            }
        });

        if ($processed % 25 !== 0) {
            $this->progressTick($this->token, $processed % 25);
        }

        $this->progressDone($this->token, "Berhasil memproses {$processed} penerima broadcast.");
    }
}
