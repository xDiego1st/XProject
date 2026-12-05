<?php

namespace Tests\Feature\System;

use App\Livewire\System\QueueMonitor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class QueueMonitorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'SUPER-ADMIN', 'guard_name' => 'web'], ['level' => 5]);
        Role::firstOrCreate(['name' => 'ADMIN', 'guard_name' => 'web'], ['level' => 4]);
        Role::firstOrCreate(['name' => 'OPERATOR', 'guard_name' => 'web'], ['level' => 2]);
    }

    public function test_super_admin_can_view_queue_monitor()
    {
        $user = User::factory()->create();
        $user->assignRole('SUPER-ADMIN');

        $response = $this->actingAs($user)->get(route('admin.system.queue.index'));
        $response->assertStatus(200);
        $response->assertSeeLivewire(QueueMonitor::class);
    }

    public function test_admin_can_view_queue_monitor()
    {
        $user = User::factory()->create();
        $user->assignRole('ADMIN');

        $response = $this->actingAs($user)->get(route('admin.system.queue.index'));
        $response->assertStatus(200);
        $response->assertSeeLivewire(QueueMonitor::class);
    }

    public function test_operator_cannot_view_queue_monitor()
    {
        $user = User::factory()->create();
        $user->assignRole('OPERATOR');

        $response = $this->actingAs($user)->get(route('admin.system.queue.index'));
        $response->assertStatus(403);
    }

    public function test_super_admin_can_retry_job()
    {
        $user = User::factory()->create();
        $user->assignRole('SUPER-ADMIN');

        Livewire::actingAs($user)
            ->test(QueueMonitor::class)
            ->call('triggerRetry', '123')
            ->assertDispatched('swal:alert');
    }

    public function test_admin_cannot_retry_job()
    {
        $user = User::factory()->create();
        $user->assignRole('ADMIN');

        Livewire::actingAs($user)
            ->test(QueueMonitor::class)
            ->call('triggerRetry', '123')
            ->assertForbidden();
    }
}
