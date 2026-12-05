<?php

declare(strict_types=1);

namespace Tests\Feature\System;

use App\Livewire\System\SchedulerMonitor;
use App\Models\User;
use App\Platform\System\SchedulerAllowlistService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SchedulerMonitorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'SUPER-ADMIN', 'guard_name' => 'web'], ['level' => 100]);
        Role::firstOrCreate(['name' => 'ADMIN', 'guard_name' => 'web'], ['level' => 80]);
        Role::firstOrCreate(['name' => 'USER', 'guard_name' => 'web'], ['level' => 10]);
    }

    public function test_super_admin_can_view_scheduler_monitor(): void
    {
        $user = User::factory()->create();
        $user->assignRole('SUPER-ADMIN');

        $response = $this->actingAs($user)->get(route('admin.system.scheduler.index'));
        $response->assertStatus(200);
        $response->assertSeeLivewire(SchedulerMonitor::class);
    }

    public function test_admin_cannot_view_scheduler_monitor(): void
    {
        $user = User::factory()->create();
        $user->assignRole('ADMIN');

        $response = $this->actingAs($user)->get(route('admin.system.scheduler.index'));
        $response->assertStatus(403);
    }

    public function test_super_admin_can_trigger_allowlisted_task_run(): void
    {
        $user = User::factory()->create();
        $user->assignRole('SUPER-ADMIN');

        $tasks = app(SchedulerAllowlistService::class)->getScheduledTasks();
        $allowlisted = collect($tasks)->firstWhere('allow_manual_run', true);
        $this->assertNotNull($allowlisted, 'Expected at least one allowlisted scheduled task.');

        Livewire::actingAs($user)
            ->test(SchedulerMonitor::class)
            ->call('triggerRun', $allowlisted['id'])
            ->assertDispatched('swal:confirmWithPassword');
    }
}
