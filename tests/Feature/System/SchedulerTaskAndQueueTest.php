<?php

declare(strict_types=1);

namespace Tests\Feature\System;

use App\Console\Commands\ReconcileSchedulerTasksCommand;
use App\Http\Controllers\SchedulerTaskDownloadController;
use App\Jobs\Tracked\BulkQueueMonitorActionJob;
use App\Livewire\Platform\TaskQueue\GlobalSchedulerTaskDock;
use App\Livewire\System\QueueMonitor;
use App\Models\Notification;
use App\Models\ScheduledTaskLog;
use App\Models\User;
use App\Platform\TaskQueue\AbortIfTaskCancelled;
use App\Platform\TaskQueue\AnomalyAlertService;
use App\Platform\TaskQueue\Events\SchedulerTaskInterrupted;
use App\Platform\TaskQueue\JobProgress;
use App\Platform\TaskQueue\QueueRegistryService;
use App\Platform\TaskQueue\SchedulerTaskRecoveryService;
use App\Services\System\QueueMonitorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Concerns\UsesIsolatedStoragePath;
use Tests\TestCase;

class SchedulerTaskAndQueueTest extends TestCase
{
    use RefreshDatabase;
    use UsesIsolatedStoragePath;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'SUPER-ADMIN', 'guard_name' => 'web'], ['level' => 100]);
        Role::firstOrCreate(['name' => 'ADMIN', 'guard_name' => 'web'], ['level' => 80]);
        Role::firstOrCreate(['name' => 'USER', 'guard_name' => 'web'], ['level' => 10]);

        Permission::firstOrCreate(['name' => 'system.queue.view', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'system.queue.manage', 'guard_name' => 'web']);
    }

    public function test_job_progress_lifecycle_cancellation_and_client_sanitization(): void
    {
        $owner = User::factory()->create();
        $token = (string) Str::uuid();

        JobProgress::init($token, 10, [
            'user_id' => $owner->id,
            'title' => 'Ekspor Data Test',
            'message' => 'Memulai...',
            'notify_on_complete' => false,
        ]);

        JobProgress::advance($token, 4, 'Memproses 4 dari 10...');
        $snapshot = JobProgress::get($token);

        $this->assertNotNull($snapshot);
        $this->assertSame('running', $snapshot['status']);
        $this->assertSame(4, $snapshot['done']);
        $this->assertSame(40, $snapshot['percent']);

        JobProgress::registerOutputFile($token, 'exports/test-secret.csv', 'local');
        JobProgress::finish($token, 'DOWNLOAD:'.storage_path('app/exports/test-secret.csv'));

        $clientTasks = JobProgress::forUserClient($owner->id, true);
        $this->assertCount(1, $clientTasks);
        $this->assertTrue($clientTasks[0]['has_download']);
        $this->assertArrayNotHasKey('download_path', $clientTasks[0]);
        $this->assertArrayNotHasKey('temp_storage_paths', $clientTasks[0]);
        $this->assertStringContainsString($token, (string) $clientTasks[0]['download_url']);

        // Cooperative cancellation checkpoint throws AbortIfTaskCancelled
        $cancelToken = (string) Str::uuid();
        JobProgress::init($cancelToken, 5, ['user_id' => $owner->id, 'notify_on_complete' => false]);
        $recovery = app(SchedulerTaskRecoveryService::class);
        $res = $recovery->cancelForUser($owner->id, $cancelToken, 'Dibatalkan uji coba');

        $this->assertTrue($res['ok']);
        $this->assertTrue(JobProgress::isCancelled($cancelToken));

        $this->expectException(AbortIfTaskCancelled::class);
        AbortIfTaskCancelled::check($cancelToken);
    }

    public function test_recovery_service_emits_generic_interrupted_event_and_cooldown_alerts(): void
    {
        Event::fake([SchedulerTaskInterrupted::class]);

        $superAdmin = User::factory()->create();
        $superAdmin->assignRole('SUPER-ADMIN');

        $owner = User::factory()->create();
        $token = (string) Str::uuid();

        JobProgress::init($token, 10, [
            'user_id' => $owner->id,
            'title' => 'Long Running Task',
            'job_class' => BulkQueueMonitorActionJob::class,
            'queue' => 'bulk',
            'max_retries' => 0,
            'notify_on_complete' => false,
        ]);
        JobProgress::markWorkerStarted($token, 999999, null, 'bulk', BulkQueueMonitorActionJob::class, 60);

        // Simulate stale heartbeat past threshold
        $stale = JobProgress::get($token);
        $stale['heartbeat_at'] = now()->subMinutes(10)->toDateTimeString();
        $stale['updated_at'] = now()->subMinutes(10)->toDateTimeString();
        Cache::put("job-progress:{$token}", $stale, 3600);

        $recovery = app(SchedulerTaskRecoveryService::class);
        $result = $recovery->reconcile();

        $this->assertGreaterThanOrEqual(1, $result['reconciled']);

        Event::assertDispatched(SchedulerTaskInterrupted::class, static function (SchedulerTaskInterrupted $event) use ($token): bool {
            return $event->token === $token && $event->status === 'failed';
        });

        $after = JobProgress::get($token);
        $this->assertSame('failed', $after['status'] ?? null);

        // AnomalyAlertService notified SUPER-ADMIN once and enforces cooldown on repeated alert
        $this->assertSame(1, Notification::where('user_id', $superAdmin->id)->where('category', 'system_anomaly')->count());

        $anomalyAlert = app(AnomalyAlertService::class);
        $secondAttempt = $anomalyAlert->alertSuperAdmins(
            fingerprint: 'task_interrupted:BulkQueueMonitorActionJob',
            title: 'Worker Antrean Terhenti / Timeout',
            message: 'Duplicate within cooldown'
        );
        $this->assertFalse($secondAttempt);
        $this->assertSame(1, Notification::where('user_id', $superAdmin->id)->where('category', 'system_anomaly')->count());

        $this->assertGreaterThanOrEqual(1, ScheduledTaskLog::count());
    }

    public function test_queue_registry_uses_non_blocking_scan_and_masks_secret_payload_keys(): void
    {
        $registry = app(QueueRegistryService::class);

        $mockRedis = new class
        {
            public bool $scanCalled = false;

            public function scan(mixed &$cursor, array $options = []): array
            {
                $this->scanCalled = true;
                if ($cursor === 0 || $cursor === '0' || $cursor === null) {
                    $cursor = '42';

                    return ['42', ['queues:bulk', 'queues:exports:delayed']];
                }
                $cursor = '0';

                return ['0', ['queues:default']];
            }

            public function keys(string $pattern): array
            {
                throw new \RuntimeException('KEYS * MUST NEVER BE CALLED');
            }
        };

        $scanned = $registry->scanRedisQueueKeys($mockRedis);
        $this->assertTrue($mockRedis->scanCalled);
        $this->assertSame(['queues:bulk', 'queues:exports:delayed', 'queues:default'], $scanned);

        // Secret masking in failed job payloads
        $failedId = DB::table('failed_jobs')->insertGetId([
            'uuid' => (string) Str::uuid(),
            'connection' => 'database',
            'queue' => 'default',
            'payload' => json_encode([
                'displayName' => 'App\\Jobs\\TestSecretJob',
                'data' => [
                    'password' => 'super-secret-password',
                    'api_key' => 'sk_live_12345',
                    'nested' => [
                        'access_token' => 'Bearer abc.def.ghi',
                        'client_secret' => 'top-secret',
                        'safe_field' => 'visible-value',
                    ],
                ],
            ]),
            'exception' => "RuntimeException: Simulated failure\n#0 test.php(1)",
            'failed_at' => now(),
        ]);

        $detail = app(QueueMonitorService::class)->getFailedJobDetail((string) $failedId);
        $this->assertNotNull($detail);
        $this->assertStringNotContainsString('super-secret-password', $detail['payload_pretty']);
        $this->assertStringNotContainsString('sk_live_12345', $detail['payload_pretty']);
        $this->assertStringNotContainsString('Bearer abc.def.ghi', $detail['payload_pretty']);
        $this->assertStringNotContainsString('top-secret', $detail['payload_pretty']);
        $this->assertStringContainsString('***REDACTED***', $detail['payload_pretty']);
        $this->assertStringContainsString('visible-value', $detail['payload_pretty']);
    }

    public function test_download_controller_enforces_private_realpath_jail_and_ownership(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $superAdmin = User::factory()->create();
        $superAdmin->assignRole('SUPER-ADMIN');

        $dir = storage_path('app/exports/test_jail');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $filePath = $dir.'/report.csv';
        file_put_contents($filePath, "col1,col2\n1,2\n");

        $token = (string) Str::uuid();
        JobProgress::init($token, 1, ['user_id' => $owner->id, 'notify_on_complete' => false]);
        JobProgress::finish($token, 'DOWNLOAD:'.$filePath);

        $controller = app(SchedulerTaskDownloadController::class);

        try {
            // 1. Non-owner denied (403)
            $this->actingAs($otherUser);
            try {
                $controller->download($token);
                $this->fail('Expected 403 for non-owner.');
            } catch (HttpException $e) {
                $this->assertSame(403, $e->getStatusCode());
            }

            // 2. Owner allowed
            $this->actingAs($owner);
            $response = $controller->download($token);
            $this->assertInstanceOf(BinaryFileResponse::class, $response);
            $this->assertSame(200, $response->getStatusCode());

            // 3. SUPER-ADMIN allowed
            $this->actingAs($superAdmin);
            $adminResponse = $controller->download($token);
            $this->assertInstanceOf(BinaryFileResponse::class, $adminResponse);

            // 4. Traversal / outside private disk blocked (404)
            $traversalToken = (string) Str::uuid();
            JobProgress::init($traversalToken, 1, ['user_id' => $owner->id, 'notify_on_complete' => false]);
            JobProgress::finish($traversalToken, 'DOWNLOAD:'.base_path('.env'));

            $this->actingAs($owner);
            try {
                $controller->download($traversalToken);
                $this->fail('Expected 404 for traversal outside private disk.');
            } catch (HttpException $e) {
                $this->assertSame(404, $e->getStatusCode());
            }
        } finally {
            @unlink($filePath);
            @rmdir($dir);
        }
    }

    public function test_queue_monitor_authorizes_system_queue_manage_and_dispatches_bulk_job(): void
    {
        Bus::fake([BulkQueueMonitorActionJob::class]);

        $viewRole = Role::firstOrCreate(['name' => 'QUEUE-VIEWER', 'guard_name' => 'web'], ['level' => 70]);
        $viewRole->syncPermissions(['system.queue.view']);

        $manageRole = Role::firstOrCreate(['name' => 'QUEUE-MANAGER', 'guard_name' => 'web'], ['level' => 75]);
        $manageRole->syncPermissions(['system.queue.view', 'system.queue.manage']);

        $viewOnlyAdmin = User::factory()->create();
        $viewOnlyAdmin->assignRole(['ADMIN', 'QUEUE-VIEWER']);

        $queueManager = User::factory()->create();
        $queueManager->assignRole(['ADMIN', 'QUEUE-MANAGER']);

        $failedId = DB::table('failed_jobs')->insertGetId([
            'uuid' => (string) Str::uuid(),
            'connection' => 'database',
            'queue' => 'bulk',
            'payload' => json_encode(['displayName' => 'App\\Jobs\\DummyJob', 'data' => ['secret' => 'hidden123']]),
            'exception' => 'RuntimeException: Test error',
            'failed_at' => now(),
        ]);

        // View-only admin can inspect masked trace/payload, but cannot mutate
        Livewire::actingAs($viewOnlyAdmin)
            ->test(QueueMonitor::class)
            ->call('viewException', (string) $failedId)
            ->assertSet('activeJobId', (string) $failedId)
            ->assertDispatched('open-exception-modal-view');

        Livewire::actingAs($viewOnlyAdmin)
            ->test(QueueMonitor::class)
            ->call('executeDelete', ['id' => (string) $failedId])
            ->assertForbidden();

        Livewire::actingAs($viewOnlyAdmin)
            ->test(QueueMonitor::class)
            ->call('executeClearAll')
            ->assertForbidden();

        // User with system.queue.manage can dispatch bulk Scheduler Task V.1.0 job
        Livewire::actingAs($queueManager)
            ->test(QueueMonitor::class)
            ->set('selected', [(string) $failedId])
            ->set('bulkAction', 'retry')
            ->call('executeBulkRetry')
            ->assertDispatched('scheduler-task-started');

        Bus::assertDispatched(BulkQueueMonitorActionJob::class);
    }

    public function test_global_scheduler_task_dock_and_reconcile_command_work(): void
    {
        $user = User::factory()->create();
        $token = (string) Str::uuid();
        JobProgress::init($token, 5, [
            'user_id' => $user->id,
            'title' => 'Global Dock Test',
            'notify_on_complete' => false,
        ]);

        $component = Livewire::actingAs($user)
            ->test(GlobalSchedulerTaskDock::class)
            ->call('loadDataInit');

        $tasks = $component->get('tasks');
        $this->assertCount(1, $tasks);
        $this->assertSame($token, $tasks[0]['token']);

        $component->call('cancelTask', $token)
            ->assertDispatched('scheduler-task-cancelled');

        $this->assertTrue(JobProgress::isCancelled($token));

        $this->artisan('scheduler-tasks:reconcile')
            ->assertExitCode(0);
    }

    public function test_http_download_routes_enforce_ownership_and_reject_symlink_and_public_disk_escape(): void
    {
        $owner = User::factory()->create(['status_account' => true, 'email_verified_at' => now()]);
        $otherUser = User::factory()->create(['status_account' => true, 'email_verified_at' => now()]);

        $dir = storage_path('app/exports/http_probe');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $filePath = $dir.'/report.csv';
        file_put_contents($filePath, "a,b\n1,2\n");

        $symlinkPath = $dir.'/escape.csv';
        @unlink($symlinkPath);
        @symlink(base_path('.env'), $symlinkPath);

        $token = (string) Str::uuid();
        JobProgress::init($token, 1, ['user_id' => $owner->id, 'notify_on_complete' => false]);
        JobProgress::finish($token, 'DOWNLOAD:'.$filePath);

        $symToken = (string) Str::uuid();
        JobProgress::init($symToken, 1, ['user_id' => $owner->id, 'notify_on_complete' => false]);
        JobProgress::finish($symToken, 'DOWNLOAD:'.$symlinkPath);

        try {
            $this->actingAs($otherUser)
                ->get(route('scheduler-tasks.download', ['token' => $token]))
                ->assertForbidden();

            $this->actingAs($otherUser)
                ->get(route('internal.scheduler-tasks.download', ['token' => $token]))
                ->assertForbidden();

            $this->actingAs($owner)
                ->get(route('scheduler-tasks.download', ['token' => $token]))
                ->assertOk();

            $this->actingAs($owner)
                ->get(route('scheduler-tasks.download', ['token' => $symToken]))
                ->assertNotFound();
        } finally {
            @unlink($symlinkPath);
            @unlink($filePath);
            @rmdir($dir);
        }
    }

    public function test_queue_monitor_rejects_retry_and_delete_mutations_for_unauthorized_users(): void
    {
        $viewRole = Role::firstOrCreate(['name' => 'QUEUE-VIEWER-PROBE', 'guard_name' => 'web'], ['level' => 70]);
        $viewRole->syncPermissions(['system.queue.view']);

        $viewOnlyAdmin = User::factory()->create(['status_account' => true]);
        $viewOnlyAdmin->assignRole(['ADMIN', 'QUEUE-VIEWER-PROBE']);

        $regularUser = User::factory()->create(['status_account' => true]);
        $regularUser->assignRole('USER');

        $failedId = DB::table('failed_jobs')->insertGetId([
            'uuid' => (string) Str::uuid(),
            'connection' => 'database',
            'queue' => 'default',
            'payload' => json_encode(['displayName' => 'App\\Jobs\\DummyProbeJob']),
            'exception' => 'RuntimeException: Probe',
            'failed_at' => now(),
        ]);

        foreach (['triggerRetry', 'executeRetry', 'triggerDelete', 'executeDelete'] as $method) {
            Livewire::actingAs($viewOnlyAdmin)
                ->test(QueueMonitor::class)
                ->call($method, (string) $failedId)
                ->assertForbidden();
        }

        foreach (['executeBulkRetry', 'executeBulkDelete', 'triggerRetryAll', 'executeRetryAll', 'triggerClearAll'] as $bulkMethod) {
            Livewire::actingAs($viewOnlyAdmin)
                ->test(QueueMonitor::class)
                ->call($bulkMethod)
                ->assertForbidden();
        }

        Livewire::actingAs($regularUser)
            ->test(QueueMonitor::class)
            ->assertForbidden();
    }

    public function test_base_layout_mounts_single_scheduler_task_dock_and_reconcile_command_is_canonical(): void
    {
        $user = User::factory()->create(['status_account' => true, 'email_verified_at' => now()]);
        $user->assignRole('USER');

        $response = $this->actingAs($user)
            ->get(route('admin.dashboard'))
            ->assertOk();

        $html = (string) $response->getContent();
        $this->assertSame(1, substr_count($html, 'id="global-scheduler-task-dock"'));
        $this->assertSame(1, substr_count($html, 'schedulerTaskDock($wire)'));
        $this->assertTrue(view()->exists('livewire.platform.task-queue.global-scheduler-task-dock'));
        $this->assertFalse(view()->exists('livewire.system.global-scheduler-task-dock'));

        $commands = Artisan::all();
        $this->assertArrayHasKey('scheduler-tasks:reconcile', $commands);
        $this->assertInstanceOf(ReconcileSchedulerTasksCommand::class, $commands['scheduler-tasks:reconcile']);
        $this->assertFalse(class_exists('App\\Console\\Commands\\SchedulerTasksReconcileCommand'));
    }
}
