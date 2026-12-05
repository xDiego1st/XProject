<?php

namespace Tests\Feature;

use App\Exports\UserExport;
use App\Livewire\Data\TableUserList;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class UserDefaultRoleOrderTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $administrator;

    protected User $regularUser;

    protected User $noRoleUser;

    protected function setUp(): void
    {
        parent::setUp();

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        User::query()->forceDelete();

        Role::updateOrCreate(['name' => 'SUPER-ADMIN', 'guard_name' => 'web'], ['level' => 5]);
        Role::updateOrCreate(['name' => 'ADMINISTRATOR', 'guard_name' => 'web'], ['level' => 4]);
        Role::updateOrCreate(['name' => 'USER', 'guard_name' => 'web'], ['level' => 1]);

        $this->superAdmin = User::factory()->create([
            'name' => 'Super Admin Alpha',
            'username' => 'superadmin_alpha',
            'email' => 'superadmin@example.com',
            'created_at' => now()->subDays(5),
        ]);
        $this->superAdmin->syncRoles(['SUPER-ADMIN']);

        $this->administrator = User::factory()->create([
            'name' => 'Admin Beta',
            'username' => 'admin_beta',
            'email' => 'admin@example.com',
            'created_at' => now()->subDays(3),
        ]);
        $this->administrator->syncRoles(['ADMINISTRATOR']);

        $this->regularUser = User::factory()->create([
            'name' => 'User Gamma',
            'username' => 'user_gamma',
            'email' => 'user@example.com',
            'created_at' => now()->subDays(1),
        ]);
        $this->regularUser->syncRoles(['USER']);

        $this->noRoleUser = User::factory()->create([
            'name' => 'User Without Role',
            'username' => 'user_norole',
            'email' => 'norole@example.com',
            'created_at' => now(),
        ]);
        $this->noRoleUser->roles()->detach();
    }

    public function test_default_user_order_is_highest_role_to_lowest(): void
    {
        $this->actingAs($this->superAdmin);

        $component = Livewire::test(TableUserList::class, ['role' => 'all']);

        $data = $component->viewData('data');
        $userIds = collect($data->items())->pluck('id')->toArray();

        // Harusnya urutannya: SUPER-ADMIN (level 5), ADMINISTRATOR (level 4), USER (level 1), NO-ROLE (level 0)
        $this->assertSame([
            $this->superAdmin->id,
            $this->administrator->id,
            $this->regularUser->id,
            $this->noRoleUser->id,
        ], $userIds);
    }

    public function test_toggle_role_order_reverses_hierarchy_sorting(): void
    {
        $this->actingAs($this->superAdmin);

        $component = Livewire::test(TableUserList::class, ['role' => 'all'])
            ->call('toggleRoleOrder');

        $this->assertEquals('asc', $component->get('sortByRole'));

        $data = $component->viewData('data');
        $userIds = collect($data->items())->pluck('id')->toArray();

        // Harusnya urutannya terbalik: NO-ROLE (0), USER (1), ADMINISTRATOR (4), SUPER-ADMIN (5)
        $this->assertSame([
            $this->noRoleUser->id,
            $this->regularUser->id,
            $this->administrator->id,
            $this->superAdmin->id,
        ], $userIds);
    }

    public function test_user_export_query_defaults_to_highest_role_first(): void
    {
        $export = new UserExport;
        $results = $export->query()->get();
        $userIds = $results->pluck('id')->toArray();

        $this->assertSame([
            $this->superAdmin->id,
            $this->administrator->id,
            $this->regularUser->id,
            $this->noRoleUser->id,
        ], $userIds);
    }
}
