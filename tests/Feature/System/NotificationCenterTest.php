<?php

namespace Tests\Feature\System;

use App\Jobs\Tracked\BulkDeleteNotificationDeliveriesJob;
use App\Livewire\Platform\Notifications\NotificationTemplateStudio;
use App\Livewire\System\NotificationCenter;
use App\Models\NotificationDelivery;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class NotificationCenterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'SUPER-ADMIN', 'guard_name' => 'web'], ['level' => 5]);
        Role::firstOrCreate(['name' => 'ADMIN', 'guard_name' => 'web'], ['level' => 4]);
        Role::firstOrCreate(['name' => 'OPERATOR', 'guard_name' => 'web'], ['level' => 2]);
    }

    public function test_admin_can_view_notification_center()
    {
        $user = User::factory()->create();
        $user->assignRole('ADMIN');

        $response = $this->actingAs($user)->get(route('admin.system.notifications.index'));
        $response->assertStatus(200);
        $response->assertSeeLivewire(NotificationCenter::class);
    }

    public function test_operator_cannot_view_notification_center()
    {
        $user = User::factory()->create();
        $user->assignRole('OPERATOR');

        $response = $this->actingAs($user)->get(route('admin.system.notifications.index'));
        $response->assertStatus(403);
    }

    public function test_super_admin_can_broadcast()
    {
        $user = User::factory()->create();
        $user->assignRole('SUPER-ADMIN');

        Livewire::actingAs($user)
            ->test(NotificationCenter::class)
            ->set('title', 'Test')
            ->set('message', 'Message')
            ->set('targetRole', 'all')
            ->set('channel_in_app', true)
            ->call('sendBroadcast')
            ->assertHasNoErrors();
    }

    public function test_admin_cannot_broadcast()
    {
        $user = User::factory()->create();
        $user->assignRole('ADMIN');

        Livewire::actingAs($user)
            ->test(NotificationCenter::class)
            ->set('title', 'Test')
            ->set('message', 'Message')
            ->set('targetRole', 'all')
            ->set('channel_in_app', true)
            ->call('sendBroadcast')
            ->assertForbidden();
    }

    public function test_notification_center_embeds_template_studio_and_route_works(): void
    {
        $superAdmin = User::factory()->create(['status_account' => 1]);
        $superAdmin->assignRole('SUPER-ADMIN');

        Livewire::actingAs($superAdmin)
            ->test(NotificationCenter::class)
            ->call('changeTab', 'templates')
            ->assertSet('activeTab', 'templates')
            ->assertSeeLivewire(NotificationTemplateStudio::class);

        $this->actingAs($superAdmin)
            ->get(route('admin.system.notifications.templates'))
            ->assertRedirect(route('admin.system.notifications.index', ['tab' => 'templates']));

        $this->actingAs($superAdmin)
            ->get(route('admin.system.notifications.index', ['tab' => 'templates']))
            ->assertOk()
            ->assertSeeLivewire(NotificationTemplateStudio::class);
    }

    public function test_bulk_delete_notification_deliveries_dispatches_async_tracked_job_with_excluded_ids(): void
    {
        Queue::fake();

        $superAdmin = User::factory()->create(['status_account' => 1]);
        $superAdmin->assignRole('SUPER-ADMIN');

        $d1 = NotificationDelivery::create([
            'user_id' => $superAdmin->id,
            'channel' => 'in_app',
            'template_key' => 'test.a',
            'idempotency_key' => 'idem-bulk-1',
            'status' => 'sent',
        ]);
        $d2 = NotificationDelivery::create([
            'user_id' => $superAdmin->id,
            'channel' => 'in_app',
            'template_key' => 'test.b',
            'idempotency_key' => 'idem-bulk-2',
            'status' => 'sent',
        ]);

        // Non-delete action must NOT dispatch or delete even with ALL_MATCHING
        Livewire::actingAs($superAdmin)
            ->test(NotificationCenter::class)
            ->set('selectAllMatching', true)
            ->set('bulkAction', '')
            ->call('bulkActionHandle', 'ALL_MATCHING');

        Queue::assertNotPushed(BulkDeleteNotificationDeliveriesJob::class);

        // ALL_MATCHING with delete action dispatches async job with excluded_ids
        Livewire::actingAs($superAdmin)
            ->test(NotificationCenter::class)
            ->set('selectAllMatching', true)
            ->set('excludedIds', [$d1->id])
            ->set('bulkAction', 'delete')
            ->call('bulkActionHandle', 'ALL_MATCHING');

        Queue::assertPushed(BulkDeleteNotificationDeliveriesJob::class, function (BulkDeleteNotificationDeliveriesJob $job) use ($d1): bool {
            return $job->isAllMatching === true
                && ($job->filterCriteria['excluded_ids'] ?? []) === [$d1->id];
        });

        // Direct job execution preserves excluded $d1 and deletes $d2
        $job = new BulkDeleteNotificationDeliveriesJob(
            ids: [],
            isAllMatching: true,
            filterCriteria: ['excluded_ids' => [$d1->id]],
            actorId: (int) $superAdmin->id,
            token: 'test-token-bulk-del'
        );
        $job->handle();

        $this->assertDatabaseHas('notification_deliveries', ['id' => $d1->id]);
        $this->assertDatabaseMissing('notification_deliveries', ['id' => $d2->id]);
    }
}
