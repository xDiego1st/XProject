<?php

declare(strict_types=1);

namespace App\Extensions\Campaigns\Jobs;

use App\Extensions\Campaigns\CampaignService;
use App\Models\NotificationCampaign;
use App\Models\NotificationCampaignRecipient;
use App\Models\NotificationDelivery;
use App\Platform\Notification\NotificationOrchestrator;
use App\Platform\TaskQueue\AbortIfTaskCancelled;
use App\Platform\TaskQueue\TrackedJob;

class ProcessNotificationCampaignJob extends TrackedJob
{
    public int $timeout = 1800;

    /**
     * @param  array<string, mixed>  $meta
     */
    public function __construct(
        public int $campaignId,
        string $token,
        array $meta = []
    ) {
        parent::__construct($token, $meta);
        $this->onQueue((string) config('platform.notifications.queue', 'notifications'));
    }

    public function handle(CampaignService $campaignService, NotificationOrchestrator $orchestrator): void
    {
        if (! $campaignService->isModuleEnabled()) {
            $this->progressFail($this->token, 'Ekstensi Campaigns dinonaktifkan (module.campaigns).');

            return;
        }

        $campaign = NotificationCampaign::find($this->campaignId);
        if (! $campaign) {
            $this->progressFail($this->token, 'Data kampanye tidak ditemukan.');

            return;
        }

        if ($campaign->status === NotificationCampaign::STATUS_CANCELLED) {
            $this->progressDone($this->token, 'Kampanye telah dibatalkan.');

            return;
        }

        $pendingTotal = $campaign->recipients()
            ->where('status', NotificationCampaignRecipient::STATUS_PENDING)
            ->count();

        if ($pendingTotal === 0) {
            $this->syncCampaignSummary($campaign);
            $this->progressDone($this->token, 'Tidak ada penerima pending untuk diproses.');

            return;
        }

        $this->progressInit($this->token, $pendingTotal, [
            'title' => "Campaign: {$campaign->title}",
            'message' => "Mengirim kampanye ke {$pendingTotal} penerima...",
        ]);

        $channels = is_array($campaign->channels) && $campaign->channels !== []
            ? $campaign->channels
            : ['in_app'];

        $processed = 0;

        $campaign->recipients()
            ->where('status', NotificationCampaignRecipient::STATUS_PENDING)
            ->with('user')
            ->orderBy('id')
            ->chunkById(100, function ($recipients) use ($campaign, $channels, $orchestrator, &$processed, $pendingTotal): void {
                foreach ($recipients as $recipient) {
                    $this->checkCancelled();

                    $freshStatus = NotificationCampaign::query()
                        ->whereKey($campaign->id)
                        ->value('status');

                    if ($freshStatus === NotificationCampaign::STATUS_CANCELLED) {
                        throw new AbortIfTaskCancelled($this->token, 'Kampanye dibatalkan oleh administrator.');
                    }

                    $user = $recipient->user;
                    if (! $user) {
                        $recipient->update([
                            'status' => NotificationCampaignRecipient::STATUS_SKIPPED,
                            'error_message' => 'User penerima tidak ditemukan.',
                            'processed_at' => now(),
                        ]);
                        $processed++;

                        continue;
                    }

                    $eventOrTemplate = $campaign->template_key ?: 'campaign.broadcast';
                    $hasTemplate = ! empty($campaign->template_key);
                    $customBody = trim((string) ($campaign->custom_body ?? ''));
                    $customTitle = trim((string) ($campaign->custom_title ?? ''));

                    $payloadData = [
                        'category' => 'system_announcement',
                        'type' => 'system',
                    ];

                    if (! $hasTemplate || ($customTitle !== '' && ! ($customBody === '' && $customTitle === $campaign->title))) {
                        $resolvedTitle = $customTitle !== '' ? $customTitle : $campaign->title;
                        $payloadData['title'] = $resolvedTitle;
                        $payloadData['email_subject'] = $resolvedTitle;
                    }

                    if (! $hasTemplate || $customBody !== '') {
                        $payloadData['body'] = (string) ($campaign->custom_body ?? '');
                        $payloadData['email_body'] = (string) ($campaign->custom_body ?? '');
                        $payloadData['wa_body'] = (string) ($campaign->custom_body ?? '');
                    }

                    $actionUrl = trim((string) ($campaign->action_url ?? ''));
                    if (! $hasTemplate || ($actionUrl !== '' && $actionUrl !== '#')) {
                        $payloadData['action_url'] = $actionUrl !== '' ? $actionUrl : '#';
                    }

                    $results = $orchestrator->send(
                        recipients: $user,
                        eventOrTemplateKey: $eventOrTemplate,
                        data: $payloadData,
                        channels: $channels,
                        subject: $campaign,
                        idempotencyKey: "campaign:{$campaign->id}:recipient:{$recipient->id}",
                        campaignId: $campaign->id,
                        sync: true,
                    );

                    $this->updateRecipientOutcome($recipient, $results);

                    $processed++;
                    if ($processed % 10 === 0) {
                        $this->progressTick($this->token, 10, "Memproses penerima {$processed}/{$pendingTotal}...");
                    }
                }
            });

        if ($processed % 10 !== 0) {
            $this->progressTick($this->token, $processed % 10);
        }

        $this->syncCampaignSummary($campaign);
        $this->progressDone($this->token, "Kampanye selesai diproses ({$processed} penerima).");
    }

    /**
     * @param  array<int, array{user_id: int, channel: string, status: string, delivery_id: int|null, idempotency_key: string}>  $results
     */
    protected function updateRecipientOutcome(NotificationCampaignRecipient $recipient, array $results): void
    {
        if ($results === []) {
            $recipient->update([
                'status' => NotificationCampaignRecipient::STATUS_SKIPPED,
                'error_message' => 'Tidak ada saluran aktif yang diproses.',
                'processed_at' => now(),
            ]);

            return;
        }

        $deliveryIds = array_values(array_filter(array_column($results, 'delivery_id')));
        $deliveries = $deliveryIds !== []
            ? NotificationDelivery::query()->whereIn('id', $deliveryIds)->get()
            : collect();

        $statuses = $deliveries->pluck('status')->all();
        $hasSent = in_array(NotificationDelivery::STATUS_SENT, $statuses, true);
        $hasFailed = in_array(NotificationDelivery::STATUS_FAILED, $statuses, true);
        $allSkipped = $statuses !== [] && count(array_unique($statuses)) === 1 && $statuses[0] === NotificationDelivery::STATUS_SKIPPED;

        if ($hasSent && ! $hasFailed) {
            $recipient->update([
                'status' => NotificationCampaignRecipient::STATUS_SENT,
                'error_message' => null,
                'processed_at' => now(),
            ]);

            return;
        }

        if ($hasFailed) {
            $errors = $deliveries->where('status', NotificationDelivery::STATUS_FAILED)
                ->pluck('error_message')
                ->filter()
                ->implode('; ');

            $recipient->update([
                'status' => NotificationCampaignRecipient::STATUS_FAILED,
                'error_message' => $errors ?: 'Pengiriman gagal pada satu atau lebih kanal.',
                'processed_at' => now(),
            ]);

            return;
        }

        if ($allSkipped) {
            $recipient->update([
                'status' => NotificationCampaignRecipient::STATUS_SKIPPED,
                'error_message' => $deliveries->pluck('error_message')->filter()->implode('; ') ?: 'Dilewati.',
                'processed_at' => now(),
            ]);

            return;
        }

        $recipient->update([
            'status' => NotificationCampaignRecipient::STATUS_SENT,
            'error_message' => null,
            'processed_at' => now(),
        ]);
    }

    protected function syncCampaignSummary(NotificationCampaign $campaign): void
    {
        $sentCount = $campaign->recipients()
            ->where('status', NotificationCampaignRecipient::STATUS_SENT)
            ->count();

        $failedCount = $campaign->recipients()
            ->where('status', NotificationCampaignRecipient::STATUS_FAILED)
            ->count();

        $totalCount = $campaign->recipients()->count();

        $finalStatus = NotificationCampaign::STATUS_COMPLETED;
        if ($sentCount === 0 && $failedCount > 0) {
            $finalStatus = NotificationCampaign::STATUS_FAILED;
        }

        $campaign->update([
            'total_recipients' => $totalCount,
            'sent_count' => $sentCount,
            'failed_count' => $failedCount,
            'status' => $finalStatus,
            'completed_at' => now(),
        ]);
    }
}
