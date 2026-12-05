<?php

namespace Tests\Feature;

use App\Livewire\Data\TableUserList;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class UserRoleManagementAndScopingTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $adminUpt;

    protected User $regularUser;

    protected function setUp(): void
    {
        parent::setUp();

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        Role::updateOrCreate(['name' => 'SUPER-ADMIN', 'guard_name' => 'web'], ['level' => 100]);
        Role::updateOrCreate(['name' => 'ADMIN', 'guard_name' => 'web'], ['level' => 80]);
        Role::updateOrCreate(['name' => 'MANAGER', 'guard_name' => 'web'], ['level' => 50]);
        Role::updateOrCreate(['name' => 'USER', 'guard_name' => 'web'], ['level' => 10]);

        $this->superAdmin = User::factory()->create([
            'username' => 'superadmin',
            'email' => 'superadmin@example.com',
        ]);
        $this->superAdmin->syncRoles(['SUPER-ADMIN']);

        $this->adminUpt = User::factory()->create([
            'name' => 'Admin Staff',
            'username' => 'adminstaff',
            'email' => 'adminstaff@example.com',
        ]);
        $this->adminUpt->syncRoles(['ADMIN']);

        $this->regularUser = User::factory()->create([
            'name' => 'Regular User',
            'username' => 'regular_user',
            'email' => 'user@example.com',
        ]);
        $this->regularUser->syncRoles(['USER']);
    }

    public function test_user_list_for_user_role_only_shows_regular_users(): void
    {
        $this->actingAs($this->superAdmin);

        // Simulasi jika akun admin sempat ketempelan role USER
        $this->adminUpt->assignRole('USER');
        $this->assertTrue($this->adminUpt->hasRole('USER'));
        $this->assertTrue($this->adminUpt->hasRole('ADMIN'));

        // Akses halaman /data/user/user/list
        Livewire::test(TableUserList::class, ['role' => 'user'])
            ->assertSee($this->regularUser->name)
            ->assertDontSee($this->adminUpt->name);
    }

    public function test_super_admin_list_only_shows_super_admin_accounts(): void
    {
        $this->actingAs($this->superAdmin);

        $adminSystem = User::factory()->create([
            'username' => 'admin',
            'email' => 'admin@example.com',
        ]);
        $adminSystem->syncRoles(['ADMIN']);

        $manager = User::factory()->create([
            'username' => 'manageruser',
            'email' => 'manager@example.com',
        ]);
        $manager->syncRoles(['MANAGER']);

        Livewire::test(TableUserList::class, ['role' => 'super-admin'])
            ->assertSee($this->superAdmin->name)
            ->assertDontSee($adminSystem->name)
            ->assertDontSee($manager->name);
    }

    public function test_super_admin_can_change_user_role_via_modal(): void
    {
        $this->actingAs($this->superAdmin);

        $targetUser = User::factory()->create(['username' => 'target_user']);
        $targetUser->syncRoles(['USER']);

        $component = Livewire::test(TableUserList::class, ['role' => 'all'])
            ->call('openChangeRoleModal', encrypt($targetUser->id))
            ->assertSet('showChangeRoleModal', true)
            ->assertSet('targetUserId', $targetUser->id)
            ->assertSet('targetUserCurrentRole', 'USER')
            ->set('selectedNewRole', 'MANAGER')
            ->call('saveChangeRole')
            ->assertSet('showChangeRoleModal', false);

        $targetUser->refresh();
        $this->assertEquals(['MANAGER'], $targetUser->getRoleNames()->toArray());
        $this->assertFalse($targetUser->hasRole('USER'));
    }

    public function test_non_super_admin_cannot_change_user_role(): void
    {
        // Berikan permission user.view agar ADMIN dapat mengakses TableUserList untuk role USER
        $perm = Permission::firstOrCreate(['name' => 'user.view', 'guard_name' => 'web']);
        Role::findByName('ADMIN')->givePermissionTo($perm);

        $this->actingAs($this->adminUpt);

        $targetUser = User::factory()->create();
        $targetUser->syncRoles(['USER']);

        Livewire::test(TableUserList::class, ['role' => 'user'])
            ->call('openChangeRoleModal', encrypt($targetUser->id))
            ->assertSet('showChangeRoleModal', false);

        $targetUser->refresh();
        $this->assertEquals(['USER'], $targetUser->getRoleNames()->toArray());
    }

    public function test_super_admin_cannot_demote_self(): void
    {
        $this->actingAs($this->superAdmin);

        Livewire::test(TableUserList::class, ['role' => 'all'])
            ->call('openChangeRoleModal', encrypt($this->superAdmin->id))
            ->set('selectedNewRole', 'USER')
            ->call('saveChangeRole');

        $this->superAdmin->refresh();
        $this->assertTrue($this->superAdmin->hasRole('SUPER-ADMIN'));
        $this->assertFalse($this->superAdmin->hasRole('USER'));
    }

    public function test_clean_user_roles_command_fixes_multi_role_anomalies(): void
    {
        // Berikan multi role anomali seperti di server
        $this->adminUpt->assignRole('USER');

        $admin = User::factory()->create(['username' => 'admin', 'email' => 'admin@example.com']);
        $admin->syncRoles(['ADMIN']);
        $admin->assignRole('SUPER-ADMIN');

        $manager = User::factory()->create(['username' => 'manageruser', 'email' => 'manager@example.com']);
        $manager->syncRoles(['MANAGER']);
        $manager->assignRole('SUPER-ADMIN');

        $this->artisan('users:clean-roles')->assertSuccessful();

        $this->adminUpt->refresh();
        $this->assertEquals(['ADMIN'], $this->adminUpt->getRoleNames()->toArray());

        $admin->refresh();
        $this->assertEquals(['ADMIN'], $admin->getRoleNames()->toArray());

        $manager->refresh();
        $this->assertEquals(['MANAGER'], $manager->getRoleNames()->toArray());

        $this->superAdmin->refresh();
        $this->assertEquals(['SUPER-ADMIN'], $this->superAdmin->getRoleNames()->toArray());
    }
}
