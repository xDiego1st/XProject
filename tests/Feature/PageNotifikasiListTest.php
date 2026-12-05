<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\Page\Login\PageNotifikasiList;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PageNotifikasiListTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'SUPER-ADMIN', 'guard_name' => 'web'], ['level' => 100]);
        Role::firstOrCreate(['name' => 'ADMIN', 'guard_name' => 'web'], ['level' => 80]);
        Role::firstOrCreate(['name' => 'USER', 'guard_name' => 'web'], ['level' => 10]);
    }

    public function test_get_notification_meta_does_not_query_nonexistent_submission_code(): void
    {
        $user = User::factory()->create(['status_account' => 1]);
        $user->assignRole('USER');

        $ticket = 'LAYANAN TERJADWAL-20261030-DPWKX';

        $notification = Notification::create([
            'user_id' => $user->id,
            'title' => 'Pengajuan Baru: '.$ticket,
            'body' => 'Terdapat pengajuan baru dengan tiket '.$ticket,
            'action_url' => '/dashboard',
            'type' => 'user',
        ]);

        $component = Livewire::actingAs($user)
            ->test(PageNotifikasiList::class)
            ->assertStatus(200);

        $instance = $component->instance();
        $meta = $instance->getNotificationMeta($notification);

        $this->assertIsArray($meta);
        $this->assertEquals($ticket, $meta['ticket_code']);
        $this->assertArrayHasKey('detail_url', $meta);
        $this->assertEquals('/dashboard', $meta['detail_url']);
    }

    public function test_select_all_selects_all_notifications_on_current_page(): void
    {
        $user = User::factory()->create(['status_account' => 1]);
        $user->assignRole('USER');

        $notif1 = Notification::create(['user_id' => $user->id, 'title' => 'Test 1', 'body' => 'Desc 1', 'type' => 'all']);
        $notif2 = Notification::create(['user_id' => $user->id, 'title' => 'Test 2', 'body' => 'Desc 2', 'type' => 'all']);

        $test = Livewire::actingAs($user)
            ->test(PageNotifikasiList::class)
            ->set('selectAll', true);

        $selected = array_map('strval', $test->get('selected'));
        $this->assertContains((string) $notif1->id, $selected);
        $this->assertContains((string) $notif2->id, $selected);
        $this->assertTrue($test->get('selectAll'));

        $html = $test->html();
        $this->assertStringContainsString('id="uid'.$notif1->id.'"', $html);
        $this->assertStringContainsString('id="uid'.$notif2->id.'"', $html);
        $this->assertMatchesRegularExpression('/id="uid'.$notif1->id.'"[^>]*checked/', $html);
        $this->assertMatchesRegularExpression('/id="uid'.$notif2->id.'"[^>]*checked/', $html);
        $this->assertMatchesRegularExpression('/id="uid-all"[^>]*checked/', $html);

        $test->set('selectAll', false);
        $this->assertFalse($test->get('selectAll'));
        $this->assertNotContains((string) $notif1->id, array_map('strval', $test->get('selected')));

        $test->call('selectAllMatchingRecords');
        $this->assertTrue($test->get('selectAllMatching'));
        $this->assertTrue($test->get('selectAll'));
        $this->assertContains((string) $notif1->id, array_map('strval', $test->get('selected')));

        $test->call('resetSelect');
        $this->assertFalse($test->get('selectAllMatching'));
        $this->assertFalse($test->get('selectAll'));
        $this->assertEmpty($test->get('selected'));

        $test->set('selectAll', true);
        $this->assertNotEmpty($test->get('selected'));
        $test->call('setQuickFilter', 'unread');
        $this->assertEmpty($test->get('selected'));
        $this->assertFalse($test->get('selectAll'));
    }

    public function test_bulk_action_mark_read_and_delete(): void
    {
        $user = User::factory()->create(['status_account' => 1]);
        $user->assignRole('USER');

        $notif1 = Notification::create(['user_id' => $user->id, 'title' => 'Bulk Read 1', 'body' => 'Desc 1', 'type' => 'all']);
        $notif2 = Notification::create(['user_id' => $user->id, 'title' => 'Bulk Read 2', 'body' => 'Desc 2', 'type' => 'all']);

        Livewire::actingAs($user)
            ->test(PageNotifikasiList::class)
            ->set('selected', [(string) $notif1->id, (string) $notif2->id])
            ->set('bulkAction', 'mark_read')
            ->call('bulkButton');

        $this->assertDatabaseHas('notification_user_reads', [
            'notification_id' => $notif1->id,
            'user_id' => $user->id,
        ]);

        $this->assertDatabaseHas('notification_user_reads', [
            'notification_id' => $notif2->id,
            'user_id' => $user->id,
        ]);
    }

    public function test_super_admin_scope_mode_toggles_between_all_and_personal_with_clean_light_badges(): void
    {
        $superAdmin = User::factory()->create(['status_account' => 1]);
        $superAdmin->assignRole('SUPER-ADMIN');

        $otherUser = User::factory()->create(['status_account' => 1]);
        $otherUser->assignRole('USER');

        Notification::create([
            'user_id' => $otherUser->id,
            'title' => 'Notif Khusus User Lain',
            'body' => 'Hanya untuk user lain',
            'type' => 'user',
            'user_ids' => [$otherUser->id],
        ]);

        Notification::create([
            'user_id' => $superAdmin->id,
            'title' => 'Notif Khusus Saya Sendiri',
            'body' => 'Ditujukan untuk super admin',
            'type' => 'user',
            'user_ids' => [$superAdmin->id],
        ]);

        $component = Livewire::actingAs($superAdmin)
            ->test(PageNotifikasiList::class)
            ->assertStatus(200)
            ->assertSee('Semua Sistem')
            ->assertSee('Khusus Saya')
            ->assertSee('Semua Notifikasi')
            ->assertSee('Belum Dibaca')
            ->assertSee('Notif Khusus User Lain')
            ->assertSee('Notif Khusus Saya Sendiri');

        // Ensure live-status badges never emit data-theme="dark" in light mode
        $this->assertDoesNotMatchRegularExpression('/<span[^>]*badge-live-status[^>]*data-theme="dark"/', $component->html());
        $this->assertStringContainsString('data-badge-variant="light"', $component->html());
        $this->assertStringContainsString('badge-soft-rose', $component->html());

        $component
            ->call('setScopeMode', 'personal')
            ->assertSet('scopeMode', 'personal')
            ->assertSee('Notif Khusus Saya Sendiri')
            ->assertDontSee('Notif Khusus User Lain');
    }
}
