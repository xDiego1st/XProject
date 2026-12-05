<?php

declare(strict_types=1);

namespace Tests\Feature\System;

use App\Livewire\System\SchedulerMonitor;
use App\Models\ScheduledTaskLog;
use App\Models\User;
use App\Platform\Audit\SystemAuditLog;
use App\Platform\Iam\SudoModeService;
use App\Platform\System\SchedulerAllowlistService;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SchedulerMonitorRceTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $adminWithoutRun;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'SUPER-ADMIN', 'guard_name' => 'web'], ['level' => 100]);
        Role::firstOrCreate(['name' => 'ADMIN', 'guard_name' => 'web'], ['level' => 80]);

        Permission::firstOrCreate(['name' => 'system.scheduler.view', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'system.scheduler.run', 'guard_name' => 'web']);

        $this->superAdmin = User::factory()->create(['status_account' => true]);
        $this->superAdmin->assignRole('SUPER-ADMIN');

        $this->adminWithoutRun = User::factory()->create(['status_account' => true]);
        $this->adminWithoutRun->assignRole('ADMIN');
    }

    public function test_raw_arbitrary_artisan_commands_are_rejected_and_logged(): void
    {
        $this->actingAs($this->superAdmin);
        app(SudoModeService::class)->markConfirmed();

        foreach ([
            'migrate:fresh',
            'tinker',
            'inspire',
            'db:wipe',
            'php -r "echo 1;"',
            'model:prune; rm -rf /',
            str_repeat('a', 64),
            hash('sha256', 'tinker|* * * * *'),
            hash('sha256', 'db:wipe|* * * * *'),
        ] as $rawPayload) {
            Livewire::test(SchedulerMonitor::class)
                ->call('executeRun', ['command' => $rawPayload])
                ->assertForbidden();

            Livewire::test(SchedulerMonitor::class)
                ->call('executeRun', ['task_id' => $rawPayload])
                ->assertForbidden();
        }

        $this->assertDatabaseHas('system_audit_logs', [
            'stream' => SystemAuditLog::STREAM_SECURITY,
            'action' => 'scheduler.rce_blocked',
            'severity' => 'critical',
        ]);
    }

    public function test_forbidden_command_cannot_be_executed_even_if_registered_in_schedule(): void
    {
        $schedule = app(Schedule::class);
        $schedule->command('tinker')->daily();

        $tasks = app(SchedulerAllowlistService::class)->getScheduledTasks();
        $tinkerTask = collect($tasks)->firstWhere('command_name', 'tinker');
        $this->assertNotNull($tinkerTask);
        $this->assertFalse($tinkerTask['allow_manual_run']);

        $this->actingAs($this->superAdmin);
        app(SudoModeService::class)->markConfirmed();

        Livewire::test(SchedulerMonitor::class)
            ->call('executeRun', ['task_id' => $tinkerTask['id']])
            ->assertForbidden();
    }

    public function test_allowlisted_task_rejects_expired_sudo_mode(): void
    {
        $tasks = app(SchedulerAllowlistService::class)->getScheduledTasks();
        $pruneTask = collect($tasks)->firstWhere('command_name', 'model:prune');
        $this->assertNotNull($pruneTask);

        $this->actingAs($this->superAdmin);
        session([SudoModeService::SESSION_KEY => now()->subMinutes(11)->getTimestamp()]);

        Livewire::test(SchedulerMonitor::class)
            ->call('executeRun', ['task_id' => $pruneTask['id']])
            ->assertForbidden();
    }

    public function test_allowlisted_task_requires_active_10_minute_sudo_mode(): void
    {
        $tasks = app(SchedulerAllowlistService::class)->getScheduledTasks();
        $pruneTask = collect($tasks)->firstWhere('command_name', 'model:prune');
        $this->assertNotNull($pruneTask);

        // Without sudo mode confirmed, executeRun must be rejected (403)
        $this->actingAs($this->superAdmin);

        Livewire::test(SchedulerMonitor::class)
            ->call('executeRun', ['task_id' => $pruneTask['id']])
            ->assertForbidden();

        // With valid password confirmation -> sudo mode active -> succeeds
        app(SudoModeService::class)->confirmWithPassword($this->superAdmin, 'password');

        Livewire::test(SchedulerMonitor::class)
            ->call('executeRun', ['task_id' => $pruneTask['id']])
            ->assertStatus(200);

        $this->assertDatabaseHas('scheduled_task_logs', [
            'command_name' => $pruneTask['signature'].' (Manual)',
            'status' => 'success',
        ]);
    }

    public function test_user_without_scheduler_run_permission_cannot_execute_task(): void
    {
        $viewOnlyRole = Role::firstOrCreate(['name' => 'SCHEDULER_VIEWER', 'guard_name' => 'web'], ['level' => 50]);
        $viewOnlyRole->givePermissionTo('system.scheduler.view');

        $viewer = User::factory()->create(['status_account' => true]);
        $viewer->assignRole($viewOnlyRole);

        $tasks = app(SchedulerAllowlistService::class)->getScheduledTasks();
        $pruneTask = collect($tasks)->firstWhere('command_name', 'model:prune');
        $this->assertNotNull($pruneTask);

        $this->actingAs($viewer);
        app(SudoModeService::class)->markConfirmed();

        Livewire::test(SchedulerMonitor::class)
            ->assertStatus(200)
            ->call('executeRun', ['task_id' => $pruneTask['id']])
            ->assertForbidden();
    }

    public function test_scheduled_task_log_mass_prunable_deletes_rows_older_than_30_days(): void
    {
        $oldLog = ScheduledTaskLog::create([
            'command_name' => 'model:prune',
            'status' => 'success',
            'duration_ms' => 12,
            'exit_code' => 0,
            'output_excerpt' => 'Old',
        ]);
        ScheduledTaskLog::where('id', $oldLog->id)->update([
            'created_at' => now()->subDays(31),
        ]);

        $recentLog = ScheduledTaskLog::create([
            'command_name' => 'model:prune',
            'status' => 'success',
            'duration_ms' => 10,
            'exit_code' => 0,
            'output_excerpt' => 'Recent',
        ]);

        Artisan::call('model:prune', ['--model' => [ScheduledTaskLog::class]]);

        $this->assertDatabaseMissing('scheduled_task_logs', ['id' => $oldLog->id]);
        $this->assertDatabaseHas('scheduled_task_logs', ['id' => $recentLog->id]);
    }
}
