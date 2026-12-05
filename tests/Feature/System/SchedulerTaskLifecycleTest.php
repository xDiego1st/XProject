<?php

declare(strict_types=1);

namespace Tests\Feature\System;

use App\Jobs\Tracked\JobProgress as LegacyJobProgress;
use App\Jobs\Tracked\TrackedJob as LegacyTrackedJob;
use App\Livewire\System\GlobalSchedulerTaskDock;
use App\Models\User;
use App\Platform\TaskQueue\AbortIfTaskCancelled;
use App\Platform\TaskQueue\Events\SchedulerTaskInterrupted;
use App\Platform\TaskQueue\JobProgress;
use App\Platform\TaskQueue\QueueRegistryService;
use App\Platform\TaskQueue\SchedulerTaskRecoveryService;
use App\Platform\TaskQueue\TrackedJob;
use App\Platform\TaskQueue\WithJobProgress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Redis;
use Livewire\Component;
use Livewire\Livewire;
use Mockery;
use Tests\Concerns\UsesIsolatedStoragePath;
use Tests\TestCase;

class SchedulerTaskLifecycleTest extends TestCase
{
    use RefreshDatabase;
    use UsesIsolatedStoragePath;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_job_progress_lifecycle_retry_spec_and_sanitization(): void
    {
        $owner = User::factory()->create();
        $token = 'task-lifecycle-001';

        $job = new DummySchedulerTrackedJob(
            items: ['a', 'b', 'c'],
            token: $token,
            meta: [
                'user_id' => $owner->id,
                'source_url' => '/system/queue-monitor',
                'title' => 'Ekspor Data Uji',
            ]
        );
        $job->onQueue('exports');

        JobProgress::init($token, 3, [
            'user_id' => $owner->id,
            'source_url' => '/system/queue-monitor',
            'title' => 'Ekspor Data Uji',
            'message' => 'Menyiapkan proses...',
            'queue' => 'exports',
            'job_class' => DummySchedulerTrackedJob::class,
        ]);

        $this->assertTrue(JobProgress::saveRetrySpec($token, $job, 'exports', 2));
        $this->assertTrue(JobProgress::hasRetrySpec($token));
        $this->assertContains($token, JobProgress::activeTokens());

        $spec = JobProgress::getRetrySpec($token);
        $this->assertNotNull($spec);
        $this->assertSame('exports', $spec['queue']);
        $this->assertInstanceOf(DummySchedulerTrackedJob::class, $spec['job']);

        // Run through AbortIfTaskCancelled middleware to verify worker PID & lifecycle tracking
        $middleware = new AbortIfTaskCancelled;
        $middleware->handle($job, function (DummySchedulerTrackedJob $runningJob): void {
            $running = JobProgress::get($runningJob->token);
            $this->assertIsArray($running);
            $this->assertNotNull($running['started_on_worker_at']);
            $this->assertSame(gethostname() ?: null, $running['worker_host']);

            $runningJob->handle();
        });

        $finished = JobProgress::get($token);
        $this->assertIsArray($finished);
        $this->assertSame('done', $finished['status']);
        $this->assertSame(100, $finished['percent']);
        $this->assertNull($finished['worker_pid']);
        $this->assertNotContains($token, JobProgress::activeTokens());

        // Verify download sanitization never exposes raw server path
        $exportDir = storage_path('app/exports/test');
        File::ensureDirectoryExists($exportDir);
        $exportFile = $exportDir.'/report.csv';
        File::put($exportFile, "id,name\n1,Alice\n");

        try {
            JobProgress::init($token, 1, [
                'force_reinit' => true,
                'user_id' => $owner->id,
                'title' => 'Ekspor File',
            ]);
            JobProgress::finish($token, "DOWNLOAD:{$exportFile}");

            $raw = JobProgress::get($token);
            $this->assertSame($exportFile, $raw['download_path']);

            $clientPayload = JobProgress::sanitizeForClient($raw);
            $this->assertArrayNotHasKey('download_path', $clientPayload);
            $this->assertArrayNotHasKey('worker_pid', $clientPayload);
            $this->assertTrue($clientPayload['has_download']);
            $this->assertSame(route('scheduler-tasks.download', ['token' => $token]), $clientPayload['download_url']);
            $this->assertStringNotContainsString($exportFile, $clientPayload['message']);
        } finally {
            File::deleteDirectory($exportDir);
        }

        // Legacy alias class shares exact state
        $this->assertSame(JobProgress::get($token), LegacyJobProgress::get($token));
    }

    public function test_cooperative_cancellation_by_owner_versus_non_owner_rejection(): void
    {
        Event::fake([SchedulerTaskInterrupted::class]);

        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $token = 'task-cancel-002';

        JobProgress::init($token, 5, [
            'user_id' => $owner->id,
            'title' => 'Proses Panjang',
            'queue' => 'bulk',
            'job_class' => DummyCancellableTrackedJob::class,
        ]);

        config(['queue.default' => 'database']);

        // Seed a pending database queue row matching this token
        DB::table('jobs')->insert([
            'queue' => 'bulk',
            'payload' => json_encode([
                'displayName' => DummyCancellableTrackedJob::class,
                'data' => [
                    'command' => serialize(new DummyCancellableTrackedJob($token)),
                ],
            ]),
            'attempts' => 0,
            'reserved_at' => null,
            'available_at' => now()->timestamp,
            'created_at' => now()->timestamp,
        ]);

        /** @var SchedulerTaskRecoveryService $recovery */
        $recovery = app(SchedulerTaskRecoveryService::class);

        // Stranger cannot cancel or retry owner's task
        $deniedCancel = $recovery->cancelForUser($stranger->id, $token, 'Hack cancel');
        $this->assertFalse($deniedCancel['ok']);
        $this->assertSame(403, $deniedCancel['code']);
        $this->assertFalse(JobProgress::isCancelled($token));

        $deniedRetry = $recovery->retryForUser($stranger->id, $token);
        $this->assertFalse($deniedRetry['ok']);
        $this->assertSame(403, $deniedRetry['code']);

        // Owner cancels cooperatively
        $accepted = $recovery->cancelForUser($owner->id, $token, 'Dibatalkan oleh pemilik.');
        $this->assertTrue($accepted['ok']);
        $this->assertTrue(JobProgress::isCancelled($token));
        $this->assertSame('cancelled', JobProgress::get($token)['status'] ?? null);
        $this->assertSame(0, DB::table('jobs')->count());

        Event::assertDispatched(SchedulerTaskInterrupted::class, static function (SchedulerTaskInterrupted $event) use ($token): bool {
            return $event->token === $token
                && $event->status === 'cancelled'
                && $event->reason === 'Dibatalkan oleh pemilik.';
        });

        // Middleware prevents cancelled job from executing
        $job = new DummyCancellableTrackedJob($token);
        (new AbortIfTaskCancelled)->handle($job, function (DummyCancellableTrackedJob $inner): void {
            $inner->handle();
        });
        $this->assertFalse($job->executedBody);

        // Direct throwIfCancelled throws AbortIfTaskCancelled, and failed() keeps status 'cancelled'
        try {
            $job->handle();
            $this->fail('Expected AbortIfTaskCancelled exception was not thrown.');
        } catch (AbortIfTaskCancelled $e) {
            $job->failed($e);
        }

        $this->assertSame('cancelled', JobProgress::get($token)['status'] ?? null);
    }

    public function test_download_controller_enforces_ownership_and_prevents_path_traversal(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();

        $exportDir = storage_path('app/exports/secure-check');
        File::ensureDirectoryExists($exportDir);
        $validFile = $exportDir.'/owner-only.txt';
        File::put($validFile, 'secret-export-payload');

        $tokenValid = 'dl-valid-001';
        JobProgress::init($tokenValid, 1, ['user_id' => $owner->id, 'title' => 'Export Valid']);
        JobProgress::finish($tokenValid, "DOWNLOAD:{$validFile}");

        $tokenTraversal = 'dl-traversal-002';
        JobProgress::init($tokenTraversal, 1, ['user_id' => $owner->id, 'title' => 'Traversal']);
        JobProgress::finish($tokenTraversal, 'DOWNLOAD:'.storage_path('app/../.env'));

        $tokenMissing = 'dl-missing-003';

        try {
            // Unauthenticated -> redirect to login
            $this->get(route('scheduler-tasks.download', ['token' => $tokenValid]))
                ->assertRedirect();

            // Stranger -> 403 Forbidden
            $this->actingAs($stranger)
                ->get(route('scheduler-tasks.download', ['token' => $tokenValid]))
                ->assertForbidden();

            // Owner -> 200 OK download
            $response = $this->actingAs($owner)
                ->get(route('scheduler-tasks.download', ['token' => $tokenValid]));
            $response->assertOk();
            $response->assertDownload('owner-only.txt');

            // Path traversal outside storage/app -> 404 Not Found
            $this->actingAs($owner)
                ->get(route('scheduler-tasks.download', ['token' => $tokenTraversal]))
                ->assertNotFound();

            // Unknown token -> 404 Not Found
            $this->actingAs($owner)
                ->get(route('scheduler-tasks.download', ['token' => $tokenMissing]))
                ->assertNotFound();
        } finally {
            File::deleteDirectory($exportDir);
        }
    }

    public function test_recovery_service_reconciles_dead_pid_stale_heartbeat_and_command(): void
    {
        Event::fake([SchedulerTaskInterrupted::class]);
        Queue::fake();

        $owner = User::factory()->create();
        $host = gethostname() ?: 'local-test-host';

        // 1. Dead local PID with retry spec available -> auto-retries
        $tokenDead = 'reconcile-dead-pid-001';
        $deadJob = new DummySchedulerTrackedJob(['x'], $tokenDead, ['user_id' => $owner->id]);
        $deadJob->onQueue('bulk');

        JobProgress::init($tokenDead, 1, [
            'user_id' => $owner->id,
            'title' => 'Job Worker Mati',
            'queue' => 'bulk',
            'max_retries' => 2,
            'auto_retry_count' => 0,
            'worker_pid' => 999999,
            'worker_host' => $host,
            'started_on_worker_at' => now()->subMinutes(2)->toDateTimeString(),
            'heartbeat_at' => now()->subSeconds(30)->toDateTimeString(),
        ]);
        JobProgress::saveRetrySpec($tokenDead, $deadJob, 'bulk', 2);

        // 2. Stale heartbeat with exhausted retries -> fails and emits SchedulerTaskInterrupted
        $tokenExhausted = 'reconcile-exhausted-002';
        config(['queue.stale_heartbeat_seconds' => 10]);

        JobProgress::init($tokenExhausted, 1, [
            'user_id' => $owner->id,
            'title' => 'Job Stale Habis Kuota',
            'queue' => 'bulk',
            'max_retries' => 1,
            'auto_retry_count' => 1,
            'started_on_worker_at' => now()->subMinutes(5)->toDateTimeString(),
            'heartbeat_at' => now()->subMinutes(2)->toDateTimeString(),
        ]);

        // 3. Queued too long without worker pickup -> marked stalled
        $tokenQueued = 'reconcile-queued-003';
        config(['queue.queued_timeout_seconds' => 10]);
        JobProgress::init($tokenQueued, 1, [
            'user_id' => $owner->id,
            'title' => 'Job Mengendap di Antrean',
            'queue' => 'default',
            'started_on_worker_at' => null,
            'heartbeat_at' => now()->subMinutes(2)->toDateTimeString(),
        ]);

        $this->artisan('scheduler-tasks:reconcile')
            ->assertSuccessful();

        $afterDead = JobProgress::get($tokenDead);
        $this->assertSame('retrying', $afterDead['status'] ?? null);
        $this->assertSame(2, $afterDead['attempt'] ?? null);
        $this->assertSame(1, $afterDead['auto_retry_count'] ?? null);
        Queue::assertPushedOn('bulk', DummySchedulerTrackedJob::class);

        $afterExhausted = JobProgress::get($tokenExhausted);
        $this->assertSame('failed', $afterExhausted['status'] ?? null);
        $this->assertStringContainsString('Auto-retry 1/1 gagal', (string) ($afterExhausted['error'] ?? ''));

        $afterQueued = JobProgress::get($tokenQueued);
        $this->assertSame('running', $afterQueued['status'] ?? null);
        $this->assertTrue((bool) ($afterQueued['is_stalled'] ?? false));

        Event::assertDispatched(SchedulerTaskInterrupted::class, 3);
    }

    public function test_queue_registry_service_discovers_queues_using_redis_scan_never_keys(): void
    {
        /** @var QueueRegistryService $registry */
        $registry = app(QueueRegistryService::class);

        $base = $registry->baseConfiguredQueues();
        $this->assertSame('default', end($base));
        foreach (['critical', 'otp', 'notifications', 'exports', 'imports', 'bulk', 'backups', 'audit'] as $expected) {
            $this->assertContains($expected, $base);
        }
        $this->assertNotContains('opd-sync', $base);

        // Mock Redis connection: SCAN must be used across cursor pages, KEYS must NEVER be called
        $mockRedis = Mockery::mock();
        $mockRedis->shouldReceive('scan')
            ->once()
            ->with(0, Mockery::on(fn ($opts): bool => is_array($opts) && ($opts['match'] ?? null) === 'queues:*'))
            ->andReturn(['42', ['app_database_queues:custom-high', 'app_database_queues:exports:delayed']]);
        $mockRedis->shouldReceive('scan')
            ->once()
            ->with('42', Mockery::on(fn ($opts): bool => is_array($opts) && ($opts['match'] ?? null) === 'queues:*'))
            ->andReturn(['0', ['app_database_queues:custom-reports:reserved']]);
        $mockRedis->shouldNotReceive('keys');

        Redis::shouldReceive('connection')
            ->with('default')
            ->once()
            ->andReturn($mockRedis);

        config(['queue.connections.redis.connection' => 'default']);

        $liveRedisQueues = $registry->discoverLiveRedisQueues('redis');
        $this->assertSame(['custom-high', 'exports', 'custom-reports'], $liveRedisQueues);

        // Also test database queue & failed_jobs discovery
        DB::table('jobs')->insert([
            'queue' => 'db-priority',
            'payload' => '{}',
            'attempts' => 0,
            'reserved_at' => null,
            'available_at' => now()->timestamp,
            'created_at' => now()->timestamp,
        ]);
        DB::table('failed_jobs')->insert([
            'uuid' => 'uuid-failed-001',
            'connection' => 'database',
            'queue' => 'failed-reports',
            'payload' => '{}',
            'exception' => 'RuntimeException',
            'failed_at' => now(),
        ]);

        $this->assertSame(['db-priority'], $registry->discoverLiveDatabaseQueues('database'));
        $this->assertSame(['failed-reports'], $registry->discoverFailedTableQueues());

        $discovered = $registry->discoverQueues('database', includeFailed: true);
        $this->assertContains('db-priority', $discovered);
        $this->assertContains('failed-reports', $discovered);
        $this->assertSame('default', end($discovered));
        $this->assertStringEndsWith(',default', $registry->discoverQueuesCsv('database'));
    }

    public function test_with_job_progress_and_global_dock_isolate_user_tasks(): void
    {
        Queue::fake();

        $owner = User::factory()->create();
        $other = User::factory()->create();

        $component = Livewire::actingAs($owner)
            ->test(DummyJobLauncherComponent::class)
            ->call('launch');

        $token = $component->get('jobToken');
        $this->assertIsString($token);
        $this->assertNotSame('', $token);

        $progress = JobProgress::get($token);
        $this->assertIsArray($progress);
        $this->assertSame($owner->id, $progress['user_id']);
        $this->assertSame('bulk', $progress['queue']);
        $this->assertSame(DummySchedulerTrackedJob::class, $progress['job_class']);
        $this->assertTrue(JobProgress::hasRetrySpec($token));
        Queue::assertPushedOn('bulk', DummySchedulerTrackedJob::class);

        // Global dock for owner shows the task; global dock for another user does not
        Livewire::actingAs($owner)
            ->test(GlobalSchedulerTaskDock::class)
            ->assertSet('activeToken', $token)
            ->assertCount('tasks', 1);

        Livewire::actingAs($other)
            ->test(GlobalSchedulerTaskDock::class)
            ->assertSet('activeToken', null)
            ->assertCount('tasks', 0);

        // Owner can cancel from GlobalSchedulerTaskDock
        Livewire::actingAs($owner)
            ->test(GlobalSchedulerTaskDock::class)
            ->call('cancelTask', $token);

        $this->assertTrue(JobProgress::isCancelled($token));
    }
}

class DummySchedulerTrackedJob extends LegacyTrackedJob
{
    /**
     * @param  array<int, string>  $items
     * @param  array<string, mixed>  $meta
     */
    public function __construct(
        public array $items = [],
        string $token = '',
        array $meta = []
    ) {
        parent::__construct($token, $meta);
    }

    public function handle(): void
    {
        $total = max(1, count($this->items));
        $this->progressInit($this->token, $total);

        foreach ($this->items as $item) {
            $this->throwIfCancelled($this->token);
            $this->progressTick($this->token, 1, "Memproses {$item}");
        }

        $this->progressDone($this->token, 'Selesai diproses.');
    }
}

class DummyCancellableTrackedJob extends TrackedJob
{
    public bool $executedBody = false;

    public function handle(): void
    {
        $this->throwIfCancelled($this->token);
        $this->executedBody = true;
    }
}

class DummyJobLauncherComponent extends Component
{
    use WithJobProgress;

    public function launch(): void
    {
        $this->startJob(
            DummySchedulerTrackedJob::class,
            [['item-1', 'item-2']],
            ['title' => 'Uji Peluncuran Job', 'total' => 2],
            'bulk'
        );
    }

    public function render(): string
    {
        return '<div></div>';
    }
}
