<?php

declare(strict_types=1);

namespace App\Extensions\Campaigns;

use App\Extensions\Campaigns\Jobs\ProcessNotificationCampaignJob;
use App\Models\Notification;
use App\Models\NotificationCampaign;
use App\Models\NotificationCampaignRecipient;
use App\Models\User;
use App\Platform\Contracts\NotificationAudienceExtensionContract;
use App\Platform\Iam\FeatureFlagService;
use App\Platform\TaskQueue\JobProgress;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CampaignService
{
    /**
     * @var array<string, NotificationAudienceExtensionContract>
     */
    protected array $audienceExtensions = [];

    public function __construct(
        protected FeatureFlagService $featureFlags,
    ) {}

    public function isModuleEnabled(?User $user = null): bool
    {
        if (! (bool) config('platform.extensions.campaigns.enabled', true)) {
            return false;
        }

        return $this->featureFlags->isEnabled('module.campaigns', $user);
    }

    /**
     * @throws AuthorizationException
     */
    public function ensureModuleEnabled(?User $user = null): void
    {
        if (! $this->isModuleEnabled($user)) {
            throw new AuthorizationException('Fitur Campaigns tidak aktif (module.campaigns).');
        }
    }

    public function registerAudienceExtension(NotificationAudienceExtensionContract $extension): void
    {
        $this->audienceExtensions[$extension->key()] = $extension;
    }

    /**
     * @return array<string, NotificationAudienceExtensionContract>
     */
    public function audienceExtensions(): array
    {
        return $this->audienceExtensions;
    }

    /**
     * Resolve target User collection using pluggable NotificationAudienceExtensionContract
     * or built-in generic filters (roles, status_account, joined_from, joined_to, user_ids).
     *
     * @param  array<string, mixed>  $criteria
     * @return Collection<int, User>
     */
    public function resolveAudienceUsers(array $criteria = []): Collection
    {
        $extensionKey = trim((string) ($criteria['audience_extension'] ?? ''));

        if ($extensionKey !== '') {
            $extension = $this->audienceExtensions[$extensionKey] ?? null;
            if ($extension === null) {
                throw new \InvalidArgumentException("Audience extension '{$extensionKey}' tidak terdaftar.");
            }

            $extensionCriteria = is_array($criteria['extension_criteria'] ?? null)
                ? $criteria['extension_criteria']
                : $criteria;

            $users = collect();
            $idsToLoad = [];

            foreach ($extension->resolveRecipients($extensionCriteria) as $recipient) {
                if ($recipient instanceof User) {
                    $users->put((int) $recipient->id, $recipient);
                } elseif (is_numeric($recipient)) {
                    $idsToLoad[] = (int) $recipient;
                }
            }

            if ($idsToLoad !== []) {
                User::query()->whereIn('id', array_values(array_unique($idsToLoad)))
                    ->get()
                    ->each(static function (User $user) use ($users): void {
                        $users->put((int) $user->id, $user);
                    });
            }

            return $users->values();
        }

        $query = User::query();

        $statusFilter = $criteria['status_account'] ?? 1;
        if ($statusFilter !== 'all' && $statusFilter !== '' && $statusFilter !== null) {
            $query->where('status_account', (int) $statusFilter);
        }

        $roles = array_values(array_filter(array_map('strval', (array) ($criteria['roles'] ?? []))));
        if ($roles !== []) {
            $query->role($roles);
        }

        $userIds = array_values(array_filter(array_map('intval', (array) ($criteria['user_ids'] ?? []))));
        if ($userIds !== []) {
            $query->whereIn('id', $userIds);
        }

        if (! empty($criteria['joined_from'])) {
            $from = Carbon::parse((string) $criteria['joined_from'])->startOfDay();
            $query->where('created_at', '>=', $from);
        }

        if (! empty($criteria['joined_to'])) {
            $to = Carbon::parse((string) $criteria['joined_to'])->endOfDay();
            $query->where('created_at', '<=', $to);
        }

        return $query->orderBy('id')->get();
    }

    /**
     * Create a campaign and materialize its recipient snapshot.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function createCampaign(array $attributes, ?User $actor = null): NotificationCampaign
    {
        $this->ensureModuleEnabled($actor);

        $channels = $this->normalizeChannels((array) ($attributes['channels'] ?? ['in_app']));
        $criteria = is_array($attributes['audience_criteria'] ?? null) ? $attributes['audience_criteria'] : [];
        $scheduledAt = ! empty($attributes['scheduled_at']) ? Carbon::parse((string) $attributes['scheduled_at']) : null;
        $status = (string) ($attributes['status'] ?? ($scheduledAt ? NotificationCampaign::STATUS_SCHEDULED : NotificationCampaign::STATUS_DRAFT));

        return DB::transaction(function () use ($attributes, $channels, $criteria, $scheduledAt, $status, $actor): NotificationCampaign {
            $campaign = NotificationCampaign::create([
                'title' => (string) $attributes['title'],
                'template_key' => $attributes['template_key'] ?? null,
                'channels' => $channels,
                'audience_criteria' => $criteria,
                'custom_title' => $attributes['custom_title'] ?? $attributes['title'],
                'custom_body' => $attributes['custom_body'] ?? '',
                'action_url' => Notification::resolveSafeRedirectUrl($attributes['action_url'] ?? '#', '#'),
                'status' => $status,
                'scheduled_at' => $scheduledAt,
                'created_by' => $actor?->id,
            ]);

            $this->syncCampaignRecipients($campaign);

            return $campaign->fresh();
        });
    }

    public function syncCampaignRecipients(NotificationCampaign $campaign): int
    {
        $users = $this->resolveAudienceUsers((array) ($campaign->audience_criteria ?? []));

        $existingUserIds = NotificationCampaignRecipient::query()
            ->where('campaign_id', $campaign->id)
            ->pluck('user_id')
            ->filter()
            ->map(static fn ($id): int => (int) $id)
            ->all();

        $existingLookup = array_flip($existingUserIds);
        $now = now();
        $inserts = [];

        foreach ($users as $user) {
            if (isset($existingLookup[(int) $user->id])) {
                continue;
            }

            $inserts[] = [
                'campaign_id' => $campaign->id,
                'user_id' => $user->id,
                'recipient_identifier' => $user->email ?: ($user->phone_e164 ?: 'user:#'.$user->id),
                'status' => NotificationCampaignRecipient::STATUS_PENDING,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($inserts !== []) {
            foreach (array_chunk($inserts, 500) as $chunk) {
                NotificationCampaignRecipient::insert($chunk);
            }
        }

        $total = NotificationCampaignRecipient::query()->where('campaign_id', $campaign->id)->count();
        $campaign->update(['total_recipients' => $total]);

        return $total;
    }

    /**
     * Dispatch or retry a campaign via Scheduler Task V.1.0 TrackedJob.
     */
    public function dispatchCampaign(
        NotificationCampaign $campaign,
        ?User $actor = null,
        bool $onlyRetryFailed = false,
        ?string $taskToken = null
    ): string {
        $this->ensureModuleEnabled($actor);

        if ($campaign->recipients()->count() === 0) {
            $this->syncCampaignRecipients($campaign);
        }

        if ($onlyRetryFailed) {
            // Partial retry: ONLY failed recipients return to pending; already-sent recipients remain untouched.
            $campaign->recipients()
                ->where('status', NotificationCampaignRecipient::STATUS_FAILED)
                ->update([
                    'status' => NotificationCampaignRecipient::STATUS_PENDING,
                    'error_message' => null,
                ]);
        }

        $pendingCount = $campaign->recipients()
            ->where('status', NotificationCampaignRecipient::STATUS_PENDING)
            ->count();

        $campaign->update([
            'status' => NotificationCampaign::STATUS_RUNNING,
            'started_at' => $campaign->started_at ?? now(),
            'completed_at' => null,
        ]);

        $token = $taskToken ?: (string) Str::uuid();
        $meta = [
            'title' => "Campaign: {$campaign->title}",
            'message' => "Mempersiapkan pengiriman ke {$pendingCount} penerima...",
            'user_id' => $actor?->id ?? $campaign->created_by,
            'campaign_id' => $campaign->id,
            'job_class' => ProcessNotificationCampaignJob::class,
            'queue' => (string) config('platform.notifications.queue', 'notifications'),
        ];

        JobProgress::init($token, max(1, $pendingCount), $meta);

        $job = new ProcessNotificationCampaignJob($campaign->id, $token, $meta);
        JobProgress::registerRetrySpec($token, $job, (string) config('platform.notifications.queue', 'notifications'));

        DB::afterCommit(static function () use ($job): void {
            dispatch($job);
        });

        return $token;
    }

    public function cancelCampaign(NotificationCampaign $campaign, ?User $actor = null): NotificationCampaign
    {
        $this->ensureModuleEnabled($actor);

        $campaign->update([
            'status' => NotificationCampaign::STATUS_CANCELLED,
            'completed_at' => now(),
        ]);

        return $campaign->fresh();
    }

    /**
     * @param  array<int, string>  $channels
     * @return array<int, string>
     */
    protected function normalizeChannels(array $channels): array
    {
        $normalized = [];
        foreach ($channels as $channel) {
            $clean = match (strtolower(trim((string) $channel))) {
                'wa' => 'whatsapp',
                'mail' => 'email',
                default => strtolower(trim((string) $channel)),
            };
            if ($clean !== '' && ! in_array($clean, $normalized, true)) {
                $normalized[] = $clean;
            }
        }

        return $normalized !== [] ? $normalized : ['in_app'];
    }
}
