<?php

namespace Tests\Feature;

use App\Jobs\Tracked\BulkLogicActionJob;
use App\Livewire\Data\TableUserList;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class UserWilayahAndTrashBulkActionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_trash_mode_includes_force_delete_bulk_action_option(): void
    {
        $admin = User::firstOrCreate(
            ['username' => 'superadmin_test'],
            [
                'name' => 'Super Admin',
                'email' => 'superadmintest@example.com',
                'password' => bcrypt('password'),
            ]
        );
        $admin->syncRoles(['SUPER-ADMIN']);

        $this->actingAs($admin);

        Livewire::test(TableUserList::class, ['role' => 'user'])
            ->set('withTrash', true)
            ->assertSeeHtml('value="force_delete"')
            ->assertSeeHtml('value="restore"');
    }

    public function test_bulk_logic_action_job_permanently_deletes_soft_deleted_model(): void
    {
        $user = User::create([
            'name' => 'To Be Force Deleted',
            'username' => 'to_force_delete',
            'email' => 'force_delete@example.com',
            'password' => bcrypt('password'),
        ]);
        $user->syncRoles(['USER']);
        $userId = $user->id;

        // Soft delete the user first
        $user->delete();
        $this->assertSoftDeleted('users', ['id' => $userId]);
        $this->assertTrue(DB::table('model_has_roles')->where('model_id', $userId)->exists());

        // Run BulkLogicActionJob directly for force_delete
        $job = new BulkLogicActionJob(User::class, 'force_delete', [$userId], 'test-token');
        $job->handle();

        // Must be permanently removed from users table
        $this->assertDatabaseMissing('users', ['id' => $userId]);
        // Roles must also be detached
        $this->assertFalse(DB::table('model_has_roles')->where('model_id', $userId)->exists());
    }

    public function test_livewire_bulk_action_force_delete_dispatches_job(): void
    {
        Queue::fake();

        $admin = User::firstOrCreate(
            ['username' => 'superadmin_test'],
            [
                'name' => 'Super Admin',
                'email' => 'superadmintest@example.com',
                'password' => bcrypt('password'),
            ]
        );
        $admin->syncRoles(['SUPER-ADMIN']);

        $user1 = User::create([
            'name' => 'User Trashed 1',
            'username' => 'trashed_1',
            'email' => 'trashed1@example.com',
            'password' => bcrypt('password'),
        ]);
        $user1->syncRoles(['USER']);
        $user1->delete();

        $this->actingAs($admin);

        Livewire::test(TableUserList::class, ['role' => 'user'])
            ->set('withTrash', true)
            ->set('selected', [(string) $user1->id])
            ->set('bulkAction', 'force_delete')
            ->call('bulkButton');

        Queue::assertPushed(BulkLogicActionJob::class);
    }

    public function test_cannot_bulk_force_delete_self_or_super_admin(): void
    {
        $admin = User::firstOrCreate(
            ['username' => 'superadmin_test'],
            [
                'name' => 'Super Admin',
                'email' => 'superadmintest@example.com',
                'password' => bcrypt('password'),
            ]
        );
        $admin->syncRoles(['SUPER-ADMIN']);

        $this->actingAs($admin);

        $component = Livewire::test(TableUserList::class, ['role' => 'user'])
            ->set('withTrash', true)
            ->set('selected', [(string) $admin->id])
            ->set('bulkAction', 'force_delete')
            ->call('bulkButton');

        // Should alert warning / access denied because cannot delete self
        $component->assertDispatched('toastMagic');
    }
}
