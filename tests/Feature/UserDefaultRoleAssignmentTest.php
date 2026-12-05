<?php

namespace Tests\Feature;

use App\Actions\Fortify\CreateNewUser;
use App\Livewire\Data\TableUserList;
use App\Models\Iam\IamSetting;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class UserDefaultRoleAssignmentTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_user_created_via_eloquent_automatically_gets_user_role(): void
    {
        $user = User::create([
            'name' => 'Eloquent Plain User',
            'username' => 'eloquent_plain_user',
            'email' => 'eloquent_plain@example.com',
            'password' => Hash::make('password'),
            'status_account' => true,
        ]);

        $this->assertTrue($user->hasRole('USER'));
        $this->assertEquals('USER', $user->role_name);
        $this->assertEquals('Pengguna', $user->role_meta['label'] ?? null);
    }

    public function test_user_created_via_factory_automatically_gets_user_role(): void
    {
        $user = User::factory()->create([
            'name' => 'Factory Plain User',
            'username' => 'factory_plain_user',
            'email' => 'factory_plain@example.com',
        ]);

        $this->assertTrue($user->hasRole('USER'));
        $this->assertEquals('USER', $user->role_name);
    }

    public function test_fortify_registration_action_assigns_user_role(): void
    {
        config(['platform.auth.registration_enabled' => true]);
        IamSetting::set('auth.registration_enabled', 'true', 'boolean', 'auth');

        $action = new CreateNewUser;
        $user = $action->create([
            'name' => 'Registered Fortify User',
            'email' => 'fortify_registered@example.com',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
            'terms' => 'yes',
        ]);

        $this->assertTrue($user->hasRole('USER'));
        $this->assertEquals('USER', $user->role_name);
    }

    public function test_table_user_list_all_mode_has_no_users_with_dash_role(): void
    {
        $superAdmin = User::role('SUPER-ADMIN')->first() ?? User::factory()->create();
        if (! $superAdmin->hasRole('SUPER-ADMIN')) {
            $superAdmin->assignRole('SUPER-ADMIN');
        }

        Auth::login($superAdmin);

        $component = Livewire::test(TableUserList::class, ['role' => 'all']);

        $data = $component->viewData('data');
        foreach ($data->items() as $item) {
            $this->assertNotEmpty($item->role_name);
            $this->assertNotEquals('-', $item->role_name);
            $this->assertNotEquals('-', $item->role_meta['label'] ?? null);
        }
    }
}
