<?php

declare(strict_types=1);

namespace Tests\Feature\Platform;

use App\Jobs\System\BackupDatabaseJob;
use App\Jobs\Tracked\BulkLogicActionJob;
use App\Models\Backup;
use App\Models\DinamisForm\Form;
use App\Models\DinamisForm\FormAnswer;
use App\Models\User;
use App\Platform\TaskQueue\JobProgress;
use App\Services\System\BackupService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Console\Command;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Mockery;
use RuntimeException;
use Tests\Concerns\UsesIsolatedStoragePath;
use Tests\TestCase;

class CommandsJobsAndSchedulerHardeningTest extends TestCase
{
    use RefreshDatabase;
    use UsesIsolatedStoragePath;

    public function test_storage_clear_dry_run_preserves_files_and_production_blocks_without_force(): void
    {
        $publicRoot = storage_path('app/public');
        $sentinelFile = $publicRoot.'/sentinel-root-file.txt';
        $extraDir = $publicRoot.'/custom-temp-dir';
        File::ensureDirectoryExists($extraDir);
        File::put($sentinelFile, 'keep-me');
        File::put($extraDir.'/nested.txt', 'keep-dir');

        $this->artisan('storage:clear', ['--dry-run' => true])
            ->assertExitCode(Command::SUCCESS);

        $this->assertFileExists($sentinelFile);
        $this->assertDirectoryExists($extraDir);
        $this->assertFileExists($extraDir.'/nested.txt');

        $originalEnv = $this->app->environment();
        $this->app->detectEnvironment(static fn (): string => 'production');
        try {
            $this->artisan('storage:clear')
                ->assertExitCode(Command::FAILURE);
        } finally {
            $this->app->detectEnvironment(static fn (): string => $originalEnv);
        }

        $this->assertFileExists($sentinelFile);
    }

    public function test_users_clean_roles_dry_run_does_not_mutate_roles_and_production_blocks_without_force(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $user = User::factory()->create(['status_account' => 1]);
        $user->syncRoles(['ADMIN', 'USER']);

        $this->artisan('users:clean-roles', ['--dry-run' => true])
            ->assertExitCode(Command::SUCCESS);

        $reloadedRoles = $user->fresh()->roles->pluck('name')->sort()->values()->all();
        $this->assertSame(['ADMIN', 'USER'], $reloadedRoles);

        $originalEnv = $this->app->environment();
        $this->app->detectEnvironment(static fn (): string => 'production');
        try {
            $this->artisan('users:clean-roles')
                ->assertExitCode(Command::FAILURE);
        } finally {
            $this->app->detectEnvironment(static fn (): string => $originalEnv);
        }

        $this->assertSame(['ADMIN', 'USER'], $user->fresh()->roles->pluck('name')->sort()->values()->all());
    }

    public function test_all_scheduled_console_events_enforce_without_overlapping_and_on_one_server(): void
    {
        $schedule = $this->app->make(Schedule::class);
        $events = $schedule->events();

        $this->assertNotEmpty($events);

        $commands = [];
        foreach ($events as $event) {
            $commandStr = (string) $event->command;
            $commands[] = $commandStr;

            $this->assertTrue(
                (bool) $event->withoutOverlapping,
                "Scheduled command [{$commandStr}] must enforce withoutOverlapping()."
            );
            $this->assertTrue(
                (bool) $event->onOneServer,
                "Scheduled command [{$commandStr}] must enforce onOneServer()."
            );
        }

        $joined = implode("\n", $commands);
        foreach (['sanctum:prune-expired', 'notifications:clean', 'model:prune', 'scheduler-tasks:reconcile'] as $expectedCmd) {
            $this->assertStringContainsString($expectedCmd, $joined);
        }
    }

    public function test_backup_database_job_retry_idempotency_and_failure_contract(): void
    {
        $user = User::factory()->create();

        $completedBackup = Backup::factory()->create([
            'created_by' => $user->id,
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        $job = new BackupDatabaseJob($completedBackup);
        $this->assertSame(3, $job->tries);
        $this->assertSame(7200, $job->timeout);
        $this->assertSame([60, 180, 300], $job->backoff());

        $backupService = Mockery::mock(BackupService::class);
        $backupService->shouldNotReceive('executeDatabaseBackup');

        // Retry of already-completed backup must be an idempotent no-op
        $job->handle($backupService);

        // failed() must never overwrite an already completed backup
        $job->failed(new RuntimeException('Transient glitch'));
        $this->assertSame('completed', $completedBackup->fresh()->status);

        // failed() must mark pending/running backup as failed with error_message
        $pendingBackup = Backup::factory()->create([
            'created_by' => $user->id,
            'status' => 'pending',
            'completed_at' => null,
        ]);

        $pendingJob = new BackupDatabaseJob($pendingBackup);
        $pendingJob->failed(new RuntimeException('pg_dump connection refused'));

        $failedRecord = $pendingBackup->fresh();
        $this->assertSame('failed', $failedRecord->status);
        $this->assertNotNull($failedRecord->completed_at);
        $this->assertSame('pg_dump connection refused', $failedRecord->error_message);
    }

    public function test_bulk_logic_action_job_handles_invalid_inputs_exclusions_and_retry_idempotency(): void
    {
        $user = User::factory()->create();
        $form = Form::factory()->create(['created_by' => $user->id]);
        $answerA = FormAnswer::factory()->create(['form_id' => $form->id, 'created_by' => $user->id]);
        $answerB = FormAnswer::factory()->create(['form_id' => $form->id, 'created_by' => $user->id]);

        // 1. Invalid model class fails progress cleanly
        $invalidModelToken = 'bulk-invalid-model-'.Str::uuid()->toString();
        $invalidJob = new BulkLogicActionJob('App\\Models\\NonExistentDummyModel', 'delete', [1], $invalidModelToken);
        $this->assertSame(1, $invalidJob->tries);
        $this->assertSame(1800, $invalidJob->timeout);
        $invalidJob->handle();

        $invalidProgress = JobProgress::get($invalidModelToken);
        $this->assertSame('failed', $invalidProgress['status'] ?? null);

        // 2. Unsupported action fails progress cleanly
        $unsupportedToken = 'bulk-unsupported-'.Str::uuid()->toString();
        $unsupportedJob = new BulkLogicActionJob(FormAnswer::class, 'unknown_bulk_op', [$answerA->id], $unsupportedToken);
        $unsupportedJob->handle();

        $unsupportedProgress = JobProgress::get($unsupportedToken);
        $this->assertSame('failed', $unsupportedProgress['status'] ?? null);

        // 3. Respects excluded_ids on delete, and restore is idempotent on non-trashed items
        $deleteToken = 'bulk-delete-'.Str::uuid()->toString();
        (new BulkLogicActionJob(
            FormAnswer::class,
            'delete',
            [$answerA->id, $answerB->id],
            $deleteToken,
            ['excluded_ids' => [(string) $answerB->id]]
        ))->handle();

        $this->assertSoftDeleted('form_answers', ['id' => $answerA->id]);
        $this->assertDatabaseHas('form_answers', ['id' => $answerB->id, 'deleted_at' => null]);

        // Re-running restore twice is idempotent
        $restoreToken = 'bulk-restore-'.Str::uuid()->toString();
        (new BulkLogicActionJob(FormAnswer::class, 'restore', [$answerA->id, $answerB->id], $restoreToken))->handle();
        (new BulkLogicActionJob(FormAnswer::class, 'restore', [$answerA->id, $answerB->id], $restoreToken.'-2'))->handle();

        $this->assertDatabaseHas('form_answers', ['id' => $answerA->id, 'deleted_at' => null]);
        $this->assertDatabaseHas('form_answers', ['id' => $answerB->id, 'deleted_at' => null]);
    }
}
