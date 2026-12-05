<?php

namespace Tests\Feature\System;

use App\Livewire\System\SystemManagementCenter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SystemManagementCenterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'SUPER-ADMIN']);
        Role::firstOrCreate(['name' => 'USER']);
    }

    public function test_super_admin_can_access_system_center()
    {
        $superAdmin = User::factory()->create();
        $superAdmin->assignRole('SUPER-ADMIN');

        $this->actingAs($superAdmin);

        $response = $this->get(route('admin.system.overview'));
        $response->assertStatus(200);
        $response->assertSeeLivewire(SystemManagementCenter::class);
    }

    public function test_component_renders_health_cards()
    {
        $superAdmin = User::factory()->create();
        $superAdmin->assignRole('SUPER-ADMIN');
        $this->actingAs($superAdmin);

        Livewire::test(SystemManagementCenter::class)
            ->assertStatus(200);
    }
}
