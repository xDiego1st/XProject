<?php

declare(strict_types=1);

namespace Tests\Feature\Notification;

use App\Events\UserNotificationBroadcasted;
use App\Extensions\Campaigns\CampaignService;
use App\Extensions\Campaigns\Console\DispatchScheduledCampaignsCommand;
use App\Extensions\Campaigns\Jobs\ProcessNotificationCampaignJob;
use App\Livewire\Account\NotificationPreferences;
use App\Livewire\Extensions\Campaigns\CampaignManager;
use App\Livewire\NotificationComponent;
use App\Livewire\Page\Login\PageNotifikasiList;
use App\Livewire\Platform\Notifications\NotificationTemplateStudio;
use App\Models\Iam\IamRoleMenuPermission;
use App\Models\Notification;
use App\Models\NotificationCampaign;
use App\Models\NotificationCampaignRecipient;
use App\Models\NotificationDelivery;
use App\Models\NotificationTemplate;
use App\Models\User;
use App\Models\UserNotificationPreference;
use App\Platform\Contracts\NotificationAudienceExtensionContract;
use App\Platform\Iam\FeatureFlagService;
use App\Platform\Iam\IamFeatureFlag;
use App\Platform\Notification\Channels\WhatsAppChannel;
use App\Platform\Notification\Jobs\DispatchNotificationDeliveryJob;
use App\Platform\Notification\NotificationOrchestrator;
use App\Platform\Notification\UserPreferenceResolver;
use Database\Seeders\NotificationTemplateSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use InvalidArgumentException;
use Livewire\Livewire;
use Mockery;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;
use WaIntegration\Laravel\Facades\WhatsApp;
use WaIntegration\Laravel\Services\WhatsAppResponse;

class NotificationEngineAndCampaignTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'SUPER-ADMIN', 'guard_name' => 'web'], ['level' => 100]);
        Role::firstOrCreate(['name' => 'ADMIN', 'guard_name' => 'web'], ['level' => 80]);
        Role::firstOrCreate(['name' => 'MANAGER', 'guard_name' => 'web'], ['level' => 50]);
        Role::firstOrCreate(['name' => 'USER', 'guard_name' => 'web'], ['level' => 10]);
    }

    public function test_orchestrator_deduplicates_deliveries_using_idempotency_key(): void
    {
        Mail::fake();

        $user = User::factory()->create(['status_account' => 1]);
        NotificationTemplate::create([
            'key' => 'workflow.status_updated',
            'name' => 'Status Berubah',
            'category' => 'workflow',
            'trigger_event' => 'workflow.status_updated',
            'channels' => ['in_app', 'email'],
            'in_app_title' => 'Status {{status}}',
            'in_app_body' => 'Halo {{user_name}}, status berubah ke {{status}}.',
            'in_app_url' => '/dashboard',
            'email_subject' => 'Status {{status}}',
            'email_body' => 'Halo {{user_name}}, status berubah ke {{status}}.',
            'is_active' => true,
        ]);

        $orchestrator = app(NotificationOrchestrator::class);

        $first = $orchestrator->send(
            recipients: $user,
            eventOrTemplateKey: 'workflow.status_updated',
            data: ['status' => 'Disetujui'],
            channels: ['in_app', 'email'],
            idempotencyKey: 'evt-workflow-101',
            sync: true,
        );

        $second = $orchestrator->send(
            recipients: $user,
            eventOrTemplateKey: 'workflow.status_updated',
            data: ['status' => 'Disetujui'],
            channels: ['in_app', 'email'],
            idempotencyKey: 'evt-workflow-101',
            sync: true,
        );

        $this->assertCount(2, $first);
        $this->assertSame('deduplicated', $second[0]['status']);
        $this->assertSame('deduplicated', $second[1]['status']);

        $this->assertSame(2, NotificationDelivery::count());
        $this->assertSame(1, Notification::where('user_id', $user->id)->count());
        Mail::assertSentCount(1);
    }

    public function test_orchestrator_respects_db_after_commit_on_transaction_rollback(): void
    {
        Queue::fake();

        $user = User::factory()->create(['status_account' => 1]);
        $orchestrator = app(NotificationOrchestrator::class);

        DB::beginTransaction();
        $orchestrator->send(
            recipients: $user,
            eventOrTemplateKey: 'workflow.rollback_test',
            data: ['title' => 'Should Rollback', 'body' => 'Rollback body'],
            channels: ['in_app', 'email'],
            idempotencyKey: 'rollback-key-1',
            sync: false,
        );
        DB::rollBack();

        Queue::assertNotPushed(DispatchNotificationDeliveryJob::class);
        $this->assertSame(0, NotificationDelivery::count());
        $this->assertSame(0, Notification::count());
    }

    public function test_user_preference_resolver_blocks_optional_opt_out_and_bypasses_security_and_otp(): void
    {
        Mail::fake();

        $user = User::factory()->create(['status_account' => 1]);
        $resolver = app(UserPreferenceResolver::class);
        $orchestrator = app(NotificationOrchestrator::class);

        // User opts out of email for 'workflow'
        $resolver->setPreference($user, 'workflow', 'email', false);
        $this->assertFalse($resolver->isChannelEnabled($user, 'workflow', 'email'));
        $this->assertTrue($resolver->isChannelEnabled($user, 'workflow', 'in_app'));

        // Attempting to opt out of security_alert or otp throws InvalidArgumentException
        $this->expectException(InvalidArgumentException::class);
        try {
            $resolver->setPreference($user, 'security_alert', 'email', false);
        } finally {
            // Even if someone forces is_enabled = false directly in DB, resolver still bypasses opt-out
            UserNotificationPreference::create([
                'user_id' => $user->id,
                'category' => 'security_alert',
                'channel' => 'email',
                'is_enabled' => false,
            ]);
            UserNotificationPreference::create([
                'user_id' => $user->id,
                'category' => 'otp',
                'channel' => 'email',
                'is_enabled' => false,
            ]);

            $this->assertTrue($resolver->isChannelEnabled($user, 'security_alert', 'email'));
            $this->assertTrue($resolver->isChannelEnabled($user, 'otp', 'email'));

            // Workflow email is skipped, security_alert & otp emails are sent
            $orchestrator->send(
                recipients: $user,
                eventOrTemplateKey: 'workflow.notice',
                data: ['category' => 'workflow', 'title' => 'Workflow', 'body' => 'Workflow body'],
                channels: ['email'],
                idempotencyKey: 'pref-wf-1',
                sync: true,
            );

            $orchestrator->send(
                recipients: $user,
                eventOrTemplateKey: 'system.security_alert',
                data: ['category' => 'security_alert', 'title' => 'Alert', 'body' => 'Login baru'],
                channels: ['email'],
                idempotencyKey: 'pref-sec-1',
                sync: true,
            );

            $orchestrator->send(
                recipients: $user,
                eventOrTemplateKey: 'auth.otp_reset',
                data: ['category' => 'otp', 'title' => 'OTP', 'body' => 'Kode OTP 123456'],
                channels: ['email'],
                idempotencyKey: 'pref-otp-1',
                sync: true,
            );

            $this->assertDatabaseHas('notification_deliveries', [
                'user_id' => $user->id,
                'template_key' => 'workflow.notice',
                'channel' => 'email',
                'status' => 'skipped',
            ]);

            $this->assertDatabaseHas('notification_deliveries', [
                'user_id' => $user->id,
                'template_key' => 'system.security_alert',
                'channel' => 'email',
                'status' => 'sent',
            ]);

            $this->assertDatabaseHas('notification_deliveries', [
                'user_id' => $user->id,
                'template_key' => 'auth.otp_reset',
                'channel' => 'email',
                'status' => 'sent',
            ]);

            Mail::assertSentCount(2);
        }
    }

    public function test_whatsapp_channel_gracefully_skips_when_waku_credentials_empty(): void
    {
        config()->set('waku.api_key', '');
        config()->set('waku.app_id', '');

        $user = User::factory()->create([
            'status_account' => 1,
            'phone_e164' => '+6281234567890',
        ]);

        $channel = app(WhatsAppChannel::class);
        $outcome = $channel->send([
            'phone' => $user->phone_e164,
            'wa_body' => 'Pesan uji coba WAKU',
        ]);

        $this->assertSame('skipped', $outcome['status']);

        $orchestrator = app(NotificationOrchestrator::class);
        $orchestrator->send(
            recipients: $user,
            eventOrTemplateKey: 'wa.test',
            data: ['category' => 'workflow', 'title' => 'WA', 'body' => 'Pesan WA'],
            channels: ['whatsapp'],
            idempotencyKey: 'wa-skip-1',
            sync: true,
        );

        $this->assertDatabaseHas('notification_deliveries', [
            'user_id' => $user->id,
            'channel' => 'whatsapp',
            'status' => 'skipped',
        ]);
    }

    public function test_whatsapp_channel_sends_via_waku_when_configured_and_mocked(): void
    {
        config()->set('wa-notifications.enabled', true);
        config()->set('waku.api_key', 'test-api-key');
        config()->set('waku.app_id', 'test-app-id');

        $mockResponse = Mockery::mock(WhatsAppResponse::class);
        $mockResponse->shouldReceive('isSuccessful')->once()->andReturn(true);
        $mockResponse->shouldReceive('messageId')->once()->andReturn('waku-msg-123');

        WhatsApp::shouldReceive('send')
            ->once()
            ->with('6281234567890', 'Pesan sukses WAKU', null, 'idem-waku-1')
            ->andReturn($mockResponse);

        $channel = app(WhatsAppChannel::class);
        $outcome = $channel->send([
            'phone' => '081234567890',
            'wa_body' => 'Pesan sukses WAKU',
            'idempotency_key' => 'idem-waku-1',
        ]);

        $this->assertSame('sent', $outcome['status']);
        $this->assertSame('waku-msg-123', $outcome['external_id']);
    }

    public function test_resolve_safe_redirect_url_blocks_open_redirect_and_xss_schemes(): void
    {
        $this->assertSame('/dashboard', Notification::resolveSafeRedirectUrl('/dashboard'));
        $this->assertSame('/web/notification?tab=unread', Notification::resolveSafeRedirectUrl('/web/notification?tab=unread'));
        $this->assertSame('#', Notification::resolveSafeRedirectUrl(null));
        $this->assertSame('#', Notification::resolveSafeRedirectUrl(''));
        $this->assertSame('#', Notification::resolveSafeRedirectUrl('#'));

        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'localhost';
        $this->assertSame('/account/profile', Notification::resolveSafeRedirectUrl("http://{$appHost}/account/profile"));

        $this->assertSame('/dashboard', Notification::resolveSafeRedirectUrl('https://evil.com/phishing'));
        $this->assertSame('/dashboard', Notification::resolveSafeRedirectUrl('//evil.com/phishing'));
        $this->assertSame('/dashboard', Notification::resolveSafeRedirectUrl('/\evil.com'));
        $this->assertSame('/dashboard', Notification::resolveSafeRedirectUrl('javascript:alert(1)'));
        $this->assertSame('/dashboard', Notification::resolveSafeRedirectUrl('data:text/html,<script>alert(1)</script>'));
    }

    public function test_portable_sql_page_notifikasi_list_mark_all_as_read_and_unread_count(): void
    {
        $user = User::factory()->create(['status_account' => 1]);
        $user->assignRole('USER');

        Notification::create([
            'user_id' => $user->id,
            'type' => 'user',
            'title' => 'Personal Notice',
            'body' => 'Personal body',
            'action_url' => 'https://evil.com/hack',
        ]);

        Notification::create([
            'type' => 'all',
            'title' => 'Global Broadcast',
            'body' => 'Global body',
            'action_url' => '/dashboard',
        ]);

        Notification::create([
            'type' => 'role',
            'target_roles' => ['USER'],
            'title' => 'Role Notice',
            'body' => 'Role body',
            'action_url' => 'javascript:alert(1)',
        ]);

        $bell = Livewire::actingAs($user)->test(NotificationComponent::class);
        $this->assertSame(3, $bell->get('unreadCount'));

        $page = Livewire::actingAs($user)
            ->test(PageNotifikasiList::class)
            ->assertStatus(200)
            ->assertViewHas('unreadCount', 3);

        // Open redirect URL must be sanitized in view/meta
        $evilNotif = Notification::where('title', 'Personal Notice')->firstOrFail();
        $meta = $page->instance()->getNotificationMeta($evilNotif);
        $this->assertNull($meta['detail_url']);

        // Mark all as read (portable PGSQL & SQLite)
        $page->call('markAllAsRead');

        $bellAfter = Livewire::actingAs($user)->test(NotificationComponent::class);
        $this->assertSame(0, $bellAfter->get('unreadCount'));
    }

    public function test_reverb_broadcasting_config_and_no_legacy_lltt_channel(): void
    {
        $this->assertSame('reverb', config('broadcasting.connections.reverb.driver'));

        Event::fake([UserNotificationBroadcasted::class]);

        $user = User::factory()->create(['status_account' => 1]);
        $orchestrator = app(NotificationOrchestrator::class);

        $orchestrator->send(
            recipients: $user,
            eventOrTemplateKey: 'realtime.ping',
            data: ['title' => 'Ping', 'body' => 'Realtime message'],
            channels: ['broadcast'],
            idempotencyKey: 'reverb-ping-1',
            sync: true,
        );

        Event::assertDispatched(UserNotificationBroadcasted::class, function (UserNotificationBroadcasted $event) use ($user): bool {
            $channels = array_map(static fn ($ch): string => $ch->name, $event->broadcastOn());

            return $event->userId === (int) $user->id
                && in_array("private-App.Models.User.{$user->id}", $channels, true);
        });

        $component = Livewire::actingAs($user)->test(NotificationComponent::class);
        $listeners = $component->instance()->getListeners();

        $this->assertArrayHasKey("echo-private:App.Models.User.{$user->id},.notification.received", $listeners);
        $this->assertStringNotContainsString('lltt-channel', implode(',', array_keys($listeners)));
    }

    public function test_notification_preferences_livewire_protects_mandatory_categories(): void
    {
        $user = User::factory()->create(['status_account' => 1]);

        $component = Livewire::actingAs($user)
            ->test(NotificationPreferences::class)
            ->assertStatus(200)
            ->assertSee('security_alert')
            ->assertSee('otp');

        // Toggle optional workflow email off
        $component->call('togglePreference', 'workflow', 'email');
        $this->assertDatabaseHas('user_notification_preferences', [
            'user_id' => $user->id,
            'category' => 'workflow',
            'channel' => 'email',
            'is_enabled' => false,
        ]);

        // Attempt to toggle security_alert off -> remains enabled
        $component->call('togglePreference', 'security_alert', 'email');
        $this->assertTrue(app(UserPreferenceResolver::class)->isChannelEnabled($user, 'security_alert', 'email'));
    }

    public function test_campaign_service_audience_extension_partial_retry_and_scheduled_command(): void
    {
        $admin = User::factory()->create(['status_account' => 1]);
        $admin->assignRole('ADMIN');

        $user1 = User::factory()->create(['status_account' => 1, 'email' => 'u1@example.test']);
        $user2 = User::factory()->create(['status_account' => 1, 'email' => 'u2@example.test']);

        $campaignService = app(CampaignService::class);
        $campaignService->registerAudienceExtension(new class implements NotificationAudienceExtensionContract
        {
            public function key(): string
            {
                return 'vip_segment';
            }

            public function label(): string
            {
                return 'VIP Segment';
            }

            public function resolveRecipients(array $criteria = []): iterable
            {
                return User::whereIn('id', $criteria['ids'] ?? [])->get();
            }
        });

        $campaign = $campaignService->createCampaign([
            'title' => 'Pengumuman Maintenance',
            'channels' => ['in_app'],
            'audience_criteria' => [
                'audience_extension' => 'vip_segment',
                'ids' => [$user1->id, $user2->id],
            ],
            'custom_body' => 'Sistem akan diperbarui malam ini.',
            'scheduled_at' => now()->subMinute(),
            'status' => NotificationCampaign::STATUS_SCHEDULED,
        ], $admin);

        $this->assertSame(2, $campaign->total_recipients);

        // Mark user1 as already sent and user2 as failed to test partial retry idempotency
        NotificationCampaignRecipient::where('campaign_id', $campaign->id)
            ->where('user_id', $user1->id)
            ->update(['status' => NotificationCampaignRecipient::STATUS_SENT, 'processed_at' => now()]);

        NotificationCampaignRecipient::where('campaign_id', $campaign->id)
            ->where('user_id', $user2->id)
            ->update(['status' => NotificationCampaignRecipient::STATUS_FAILED, 'error_message' => 'Simulated timeout']);

        $token = $campaignService->dispatchCampaign($campaign, $admin, onlyRetryFailed: true);

        // Execute the TrackedJob directly
        $job = new ProcessNotificationCampaignJob($campaign->id, $token);
        app()->call([$job, 'handle']);

        // user1 was already sent -> 0 new in-app notifications for user1; user2 got retried -> 1 notification for user2
        $this->assertSame(0, Notification::where('user_id', $user1->id)->count());
        $this->assertSame(1, Notification::where('user_id', $user2->id)->count());

        $campaign->refresh();
        $this->assertSame(NotificationCampaign::STATUS_COMPLETED, $campaign->status);
        $this->assertSame(2, $campaign->sent_count);
        $this->assertSame(0, $campaign->failed_count);

        // Scheduled command test
        $scheduledCampaign = $campaignService->createCampaign([
            'title' => 'Scheduled Campaign',
            'channels' => ['in_app'],
            'audience_criteria' => ['user_ids' => [$user1->id]],
            'custom_body' => 'Scheduled body',
            'scheduled_at' => now()->subMinutes(5),
            'status' => NotificationCampaign::STATUS_SCHEDULED,
        ], $admin);

        Queue::fake();
        $kernel = $this->app->make(Kernel::class);
        $kernel->registerCommand($this->app->make(DispatchScheduledCampaignsCommand::class));
        Artisan::call('campaigns:dispatch');
        Queue::assertPushed(ProcessNotificationCampaignJob::class, function ($pushedJob) use ($scheduledCampaign): bool {
            return $pushedJob->campaignId === $scheduledCampaign->id;
        });
    }

    public function test_campaigns_are_rejected_when_module_campaigns_is_disabled(): void
    {
        $admin = User::factory()->create(['status_account' => 1]);
        $admin->assignRole('ADMIN');

        // Disable via Tier-1 config/platform.php
        config()->set('platform.extensions.campaigns.enabled', false);

        Livewire::actingAs($admin)
            ->test(CampaignManager::class)
            ->assertForbidden();

        $this->expectException(AuthorizationException::class);
        app(CampaignService::class)->createCampaign([
            'title' => 'Blocked Campaign',
            'channels' => ['in_app'],
            'custom_body' => 'Should fail',
        ], $admin);
    }

    public function test_campaigns_are_rejected_when_feature_flag_is_disabled(): void
    {
        config()->set('platform.extensions.campaigns.enabled', true);

        IamFeatureFlag::create([
            'key' => 'module.campaigns',
            'display_name' => 'Campaigns Module',
            'is_enabled' => false,
            'rollout_percentage' => 100,
        ]);
        app(FeatureFlagService::class)->invalidateAllCache();

        $admin = User::factory()->create(['status_account' => 1]);
        $admin->assignRole('ADMIN');

        Livewire::actingAs($admin)
            ->test(CampaignManager::class)
            ->assertForbidden();
    }

    public function test_campaign_manager_livewire_works_when_module_enabled(): void
    {
        config()->set('platform.extensions.campaigns.enabled', true);

        $admin = User::factory()->create(['status_account' => 1]);
        $admin->assignRole('ADMIN');

        Livewire::actingAs($admin)
            ->test(CampaignManager::class)
            ->assertStatus(200)
            ->set('campaignTitle', 'Rilis Fitur Baru')
            ->set('customBody', 'Selamat datang di versi terbaru platform.')
            ->set('channelInApp', true)
            ->call('saveCampaign', false)
            ->assertHasNoErrors();

        $this->assertDatabaseHas('notification_campaigns', [
            'title' => 'Rilis Fitur Baru',
            'status' => 'draft',
        ]);
    }

    public function test_notification_template_studio_crud_and_neutral_sample_preview(): void
    {
        $admin = User::factory()->create(['status_account' => 1]);
        $admin->assignRole('ADMIN');

        $regularUser = User::factory()->create(['status_account' => 1]);
        $regularUser->assignRole('USER');

        Livewire::actingAs($regularUser)
            ->test(NotificationTemplateStudio::class)
            ->assertForbidden();

        $component = Livewire::actingAs($admin)
            ->test(NotificationTemplateStudio::class)
            ->assertStatus(200)
            ->call('openCreateModal')
            ->assertSet('showEditor', true)
            ->set('editName', 'Pembaruan Pengajuan')
            ->set('editKey', 'workflow.studio_test')
            ->set('editCategory', 'workflow')
            ->set('channelInApp', true)
            ->set('channelEmail', true)
            ->set('channelWhatsapp', true)
            ->set('editInAppTitle', 'Status {{status}}')
            ->set('editInAppBody', 'Halo {{user_name}}, berkas {{reference_number}} berstatus {{status}}.')
            ->set('editInAppUrl', '/dashboard')
            ->set('editEmailSubject', 'Email {{reference_number}}')
            ->set('editEmailBody', 'Kepada {{user_name}}, status terkini: {{status}}.')
            ->set('editWaBody', 'Halo *{{user_name}}*, ref {{reference_number}} -> *{{status}}*')
            ->call('refreshPreview');

        $preview = $component->get('previewOutput');
        $this->assertSame('Status Disetujui', $preview['title']);
        $this->assertStringContainsString('Budi Santoso', $preview['body']);
        $this->assertStringContainsString('REF-2026-001', $preview['body']);
        $this->assertSame('Email REF-2026-001', $preview['email_subject']);
        $this->assertStringContainsString('Disetujui', $preview['email_body']);
        $this->assertStringContainsString('Budi Santoso', $preview['wa_body']);

        $component->call('saveTemplate')->assertHasNoErrors();

        $this->assertDatabaseHas('notification_templates', [
            'key' => 'workflow.studio_test',
            'in_app_title' => 'Status {{status}}',
            'email_subject' => 'Email {{reference_number}}',
        ]);
    }

    public function test_campaign_with_template_key_and_empty_custom_body_preserves_template_channel_bodies(): void
    {
        Mail::fake();
        config()->set('platform.extensions.campaigns.enabled', true);

        $admin = User::factory()->create(['status_account' => 1]);
        $admin->assignRole('ADMIN');
        $recipientUser = User::factory()->create(['status_account' => 1, 'email' => 'target@example.test']);

        NotificationTemplate::create([
            'key' => 'campaign.multi_tpl',
            'name' => 'Multi Template',
            'category' => 'system',
            'trigger_event' => 'campaign.multi_tpl',
            'channels' => ['in_app', 'email'],
            'in_app_title' => 'Judul Template {{user_name}}',
            'in_app_body' => 'Isi In-App Template untuk {{user_name}}.',
            'in_app_url' => '/dashboard',
            'email_subject' => 'Subjek Email Template',
            'email_body' => 'Isi Email Template untuk {{user_name}}.',
            'is_active' => true,
        ]);

        Livewire::actingAs($admin)
            ->test(CampaignManager::class)
            ->set('campaignTitle', 'Kampanye Pakai Template')
            ->set('templateKey', 'campaign.multi_tpl')
            ->set('customBody', '')
            ->set('channelInApp', true)
            ->set('channelEmail', true)
            ->call('saveCampaign', false)
            ->assertHasNoErrors();

        $campaign = NotificationCampaign::where('title', 'Kampanye Pakai Template')->firstOrFail();
        $campaign->recipients()->delete();
        NotificationCampaignRecipient::create([
            'campaign_id' => $campaign->id,
            'user_id' => $recipientUser->id,
            'recipient_identifier' => $recipientUser->email,
            'status' => NotificationCampaignRecipient::STATUS_PENDING,
        ]);

        $token = app(CampaignService::class)->dispatchCampaign($campaign, $admin);
        app()->call([new ProcessNotificationCampaignJob($campaign->id, $token), 'handle']);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $recipientUser->id,
            'title' => "Judul Template {$recipientUser->name}",
            'body' => "Isi In-App Template untuk {$recipientUser->name}.",
        ]);
        Mail::assertSentCount(1);
    }

    public function test_campaign_route_accessible_via_menu_access_without_system_center_permission(): void
    {
        config()->set('platform.extensions.campaigns.enabled', true);

        $permView = Permission::firstOrCreate(['name' => 'campaigns.view', 'guard_name' => 'web']);
        $managerRole = Role::where('name', 'MANAGER')->firstOrFail();
        $managerRole->givePermissionTo($permView);

        IamRoleMenuPermission::updateOrCreate(
            ['role_id' => $managerRole->id, 'menu_key' => 'campaigns'],
            ['route_name' => 'admin.extensions.campaigns.index', 'is_visible' => true, 'can_access' => true]
        );

        $manager = User::factory()->create(['status_account' => 1]);
        $manager->assignRole('MANAGER');

        $this->actingAs($manager)
            ->get(route('admin.extensions.campaigns.index'))
            ->assertOk();

        $regular = User::factory()->create(['status_account' => 1]);
        $regular->assignRole('USER');

        $this->actingAs($regular)
            ->get(route('admin.extensions.campaigns.index'))
            ->assertForbidden();
    }

    public function test_admin_mark_all_as_read_respects_visible_for_scope(): void
    {
        $admin = User::factory()->create(['status_account' => 1]);
        $admin->assignRole('ADMIN');

        $otherUser = User::factory()->create(['status_account' => 1]);
        $otherUser->assignRole('USER');

        $privateForOther = Notification::create([
            'user_id' => $otherUser->id,
            'type' => 'user',
            'title' => 'Private Other User',
            'body' => 'Secret body',
            'action_url' => '/dashboard',
        ]);

        $visibleToAdmin = Notification::create([
            'user_id' => $admin->id,
            'type' => 'user',
            'title' => 'Admin Notice',
            'body' => 'Admin body',
            'action_url' => '/dashboard',
        ]);

        Livewire::actingAs($admin)
            ->test(PageNotifikasiList::class)
            ->call('markAllAsRead');

        $this->assertDatabaseHas('notification_user_reads', [
            'notification_id' => $visibleToAdmin->id,
            'user_id' => $admin->id,
        ]);

        $this->assertDatabaseMissing('notification_user_reads', [
            'notification_id' => $privateForOther->id,
            'user_id' => $admin->id,
        ]);
    }

    public function test_notification_template_seeder_uses_security_center_url(): void
    {
        $this->seed(NotificationTemplateSeeder::class);

        $this->assertDatabaseHas('notification_templates', [
            'key' => 'system.security_alert',
            'in_app_url' => '/system/security-center',
        ]);
    }
}
