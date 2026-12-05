<?php

declare(strict_types=1);

namespace Tests\Feature\Notification;

use App\Extensions\Campaigns\CampaignService;
use App\Extensions\Campaigns\Jobs\ProcessNotificationCampaignJob;
use App\Models\Notification;
use App\Models\NotificationCampaign;
use App\Models\NotificationCampaignRecipient;
use App\Models\NotificationDelivery;
use App\Models\User;
use App\Platform\Notification\Channels\WhatsAppChannel;
use App\Platform\Notification\Jobs\DispatchNotificationDeliveryJob;
use App\Platform\Notification\NotificationOrchestrator;
use App\Platform\Notification\UserPreferenceResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class Phase5NotificationBoundaryRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'SUPER-ADMIN', 'guard_name' => 'web'], ['level' => 100]);
        Role::firstOrCreate(['name' => 'ADMIN', 'guard_name' => 'web'], ['level' => 80]);
        Role::firstOrCreate(['name' => 'USER', 'guard_name' => 'web'], ['level' => 10]);
    }

    public function test_queued_duplicate_dispatch_with_identical_idempotency_key_pushes_only_one_job(): void
    {
        Queue::fake();

        $user = User::factory()->create(['status_account' => 1]);
        $orchestrator = app(NotificationOrchestrator::class);

        $first = $orchestrator->send(
            recipients: $user,
            eventOrTemplateKey: 'billing.invoice_ready',
            data: ['title' => 'Invoice Ready', 'body' => 'Your invoice is ready.'],
            channels: ['email'],
            idempotencyKey: 'inv-2026-001',
            sync: false,
        );

        $second = $orchestrator->send(
            recipients: $user,
            eventOrTemplateKey: 'billing.invoice_ready',
            data: ['title' => 'Invoice Ready', 'body' => 'Your invoice is ready.'],
            channels: ['email'],
            idempotencyKey: 'inv-2026-001',
            sync: false,
        );

        $this->assertSame(NotificationDelivery::STATUS_PENDING, $first[0]['status']);
        $this->assertSame('deduplicated', $second[0]['status']);
        $this->assertSame(1, NotificationDelivery::count());
        Queue::assertPushed(DispatchNotificationDeliveryJob::class, 1);
    }

    public function test_marketing_and_general_opt_outs_suppress_delivery_while_security_alert_and_otp_bypass_case_insensitively(): void
    {
        Mail::fake();

        $user = User::factory()->create(['status_account' => 1]);
        $resolver = app(UserPreferenceResolver::class);
        $orchestrator = app(NotificationOrchestrator::class);

        $resolver->setPreference($user, 'marketing', 'email', false);
        $resolver->setPreference($user, 'general', 'email', false);

        $orchestrator->send(
            recipients: $user,
            eventOrTemplateKey: 'campaign.promo',
            data: ['category' => 'marketing', 'title' => 'Promo', 'body' => 'Diskon 50%'],
            channels: ['email'],
            idempotencyKey: 'mkt-optout-1',
            sync: true,
        );

        $orchestrator->send(
            recipients: $user,
            eventOrTemplateKey: 'general.digest',
            data: ['category' => 'general', 'title' => 'Digest', 'body' => 'Ringkasan mingguan'],
            channels: ['email'],
            idempotencyKey: 'gen-optout-1',
            sync: true,
        );

        $orchestrator->send(
            recipients: $user,
            eventOrTemplateKey: 'security.login_alert',
            data: ['category' => 'SECURITY_ALERT', 'title' => 'Login Baru', 'body' => 'Perangkat baru terdeteksi'],
            channels: ['email'],
            idempotencyKey: 'sec-bypass-1',
            sync: true,
        );

        $orchestrator->send(
            recipients: $user,
            eventOrTemplateKey: 'auth.otp',
            data: ['category' => ' OTP ', 'title' => 'OTP', 'body' => 'Kode OTP 654321'],
            channels: ['email'],
            idempotencyKey: 'otp-bypass-1',
            sync: true,
        );

        $this->assertDatabaseHas('notification_deliveries', [
            'user_id' => $user->id,
            'template_key' => 'campaign.promo',
            'status' => NotificationDelivery::STATUS_SKIPPED,
        ]);
        $this->assertDatabaseHas('notification_deliveries', [
            'user_id' => $user->id,
            'template_key' => 'general.digest',
            'status' => NotificationDelivery::STATUS_SKIPPED,
        ]);
        $this->assertDatabaseHas('notification_deliveries', [
            'user_id' => $user->id,
            'template_key' => 'security.login_alert',
            'status' => NotificationDelivery::STATUS_SENT,
        ]);
        $this->assertDatabaseHas('notification_deliveries', [
            'user_id' => $user->id,
            'template_key' => 'auth.otp',
            'status' => NotificationDelivery::STATUS_SENT,
        ]);

        Mail::assertSentCount(2);
    }

    public function test_whatsapp_channel_with_empty_api_key_marks_skipped_even_when_app_id_is_set(): void
    {
        config()->set('wa-notifications.enabled', true);
        config()->set('waku.api_key', '');
        config()->set('waku.app_id', 'configured-app-id');

        $channel = app(WhatsAppChannel::class);
        $outcome = $channel->send([
            'phone' => '+6281234567890',
            'wa_body' => 'Tes WAKU tanpa API key',
        ]);

        $this->assertSame('skipped', $outcome['status']);
        $this->assertSame('missing_credentials', $outcome['metadata']['reason']);
    }

    public function test_resolve_safe_redirect_url_blocks_userinfo_backslash_and_mixed_case_xss_vectors(): void
    {
        $this->assertSame('/dashboard', Notification::resolveSafeRedirectUrl('https://evil.com'));
        $this->assertSame('/dashboard', Notification::resolveSafeRedirectUrl('//evil.com'));
        $this->assertSame('/dashboard', Notification::resolveSafeRedirectUrl('///evil.com'));
        $this->assertSame('/dashboard', Notification::resolveSafeRedirectUrl('/\\evil.com'));
        $this->assertSame('/dashboard', Notification::resolveSafeRedirectUrl('javascript:alert(1)'));
        $this->assertSame('/dashboard', Notification::resolveSafeRedirectUrl('  JaVaScRiPt:alert(1)'));
        $this->assertSame('/dashboard', Notification::resolveSafeRedirectUrl('http://localhost@evil.com/admin'));
        $this->assertSame('/dashboard', Notification::resolveSafeRedirectUrl('https://localhost\\@evil.com'));
        $this->assertSame('/dashboard', Notification::resolveSafeRedirectUrl('evil.com'));
    }

    public function test_campaign_partial_retry_skips_recipients_already_delivered_and_sent_in_previous_run(): void
    {
        $admin = User::factory()->create(['status_account' => 1]);
        $admin->assignRole('ADMIN');

        $user1 = User::factory()->create(['status_account' => 1]);
        $user2 = User::factory()->create(['status_account' => 1]);

        $campaignService = app(CampaignService::class);
        $orchestrator = app(NotificationOrchestrator::class);

        $campaign = $campaignService->createCampaign([
            'title' => 'Two-Run Partial Retry',
            'channels' => ['in_app'],
            'audience_criteria' => ['user_ids' => [$user1->id, $user2->id]],
            'custom_body' => 'Pemeliharaan sistem terjadwal.',
        ], $admin);

        // Simulate Run 1: user1 succeeded (received 1 notification & marked sent), user2 failed
        $recipient1 = NotificationCampaignRecipient::where('campaign_id', $campaign->id)
            ->where('user_id', $user1->id)
            ->firstOrFail();

        $orchestrator->send(
            recipients: $user1,
            eventOrTemplateKey: 'campaign.broadcast',
            data: ['title' => $campaign->title, 'body' => $campaign->custom_body],
            channels: ['in_app'],
            subject: $campaign,
            idempotencyKey: "campaign:{$campaign->id}:recipient:{$recipient1->id}",
            campaignId: $campaign->id,
            sync: true,
        );

        $recipient1->update(['status' => NotificationCampaignRecipient::STATUS_SENT, 'processed_at' => now()]);
        NotificationCampaignRecipient::where('campaign_id', $campaign->id)
            ->where('user_id', $user2->id)
            ->update(['status' => NotificationCampaignRecipient::STATUS_FAILED, 'error_message' => 'Gateway timeout']);

        // Run 2: retry failed only
        $token = $campaignService->dispatchCampaign($campaign, $admin, onlyRetryFailed: true);
        app()->call([new ProcessNotificationCampaignJob($campaign->id, $token), 'handle']);

        // user1 must still have ONLY 1 notification (never re-sent), user2 now has 1
        $this->assertSame(1, Notification::where('user_id', $user1->id)->count());
        $this->assertSame(1, Notification::where('user_id', $user2->id)->count());

        $campaign->refresh();
        $this->assertSame(NotificationCampaign::STATUS_COMPLETED, $campaign->status);
        $this->assertSame(2, $campaign->sent_count);
        $this->assertSame(0, $campaign->failed_count);
    }
}
