<?php

declare(strict_types=1);

namespace Tests\Feature\System;

use App\Events\Backup\BackupCompleted;
use App\Jobs\CloudStorage\UploadBackupToCloudJob as LegacyUploadBackupToCloudJob;
use App\Jobs\Tracked\UploadBackupToCloudJob as TrackedUploadBackupToCloudJob;
use App\Livewire\System\Database\TableDatabaseStatistics;
use App\Livewire\System\DatabaseMonitor;
use App\Models\CloudStorageConnection;
use App\Models\Notification;
use App\Models\ScheduledTaskLog;
use App\Models\SystemManagement;
use App\Models\User;
use App\Platform\Contracts\DatabaseInspectorDriverContract;
use App\Platform\Iam\SudoModeService;
use App\Platform\Iam\UnifiedAuthorizationService;
use App\Platform\System\Backup\Backup;
use App\Platform\System\Backup\BackupService;
use App\Platform\System\Database\DatabaseMonitorService;
use App\Platform\System\Database\DatabasePiiSanitizer;
use App\Platform\System\Database\DatabaseQueryAstValidator;
use App\Platform\System\Database\DbMonitorSnapshot;
use App\Platform\System\Database\MySqlInspectorDriver;
use App\Platform\System\Database\PostgresInspectorDriver;
use App\Platform\System\Database\SqliteInspectorDriver;
use App\Policies\BackupPolicy;
use App\Policies\DatabaseMonitorPolicy;
use App\Policies\ScheduledTaskLogPolicy;
use App\Policies\SystemManagementPolicy;
use App\Services\CloudStorage\CloudStorageManager;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use RuntimeException;
use Spatie\Backup\Events\BackupHasFailed;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\Concerns\UsesIsolatedStoragePath;
use Tests\TestCase;
use ZipArchive;

class DatabaseMonitorAndBackupTest extends TestCase
{
    use RefreshDatabase;
    use UsesIsolatedStoragePath;

    protected User $superAdmin;

    protected User $regularUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->superAdmin = User::factory()->create(['status_account' => 1]);
        $this->superAdmin->syncRoles(['SUPER-ADMIN']);

        $this->regularUser = User::factory()->create(['status_account' => 1]);
        $this->regularUser->syncRoles(['USER']);
    }

    public function test_database_inspector_drivers_implement_contract_and_resolve_cleanly(): void
    {
        $service = app(DatabaseMonitorService::class);
        $driver = $service->resolveDriver();

        $this->assertInstanceOf(DatabaseInspectorDriverContract::class, $driver);
        $this->assertInstanceOf(SqliteInspectorDriver::class, $driver);

        $this->assertInstanceOf(DatabaseInspectorDriverContract::class, new PostgresInspectorDriver);
        $this->assertInstanceOf(DatabaseInspectorDriverContract::class, new MySqlInspectorDriver);
        $this->assertInstanceOf(DatabaseInspectorDriverContract::class, new SqliteInspectorDriver);

        $overview = $service->getOverviewMetrics();
        $this->assertSame('sqlite', $overview['driver']);
        $this->assertFalse($overview['supports_pg_stats']);
        $this->assertGreaterThan(0, $overview['total_tables']);
    }

    public function test_pii_sanitizer_masks_sensitive_literals_and_explain_output(): void
    {
        $sanitizer = new DatabasePiiSanitizer;

        $sql = "SELECT * FROM users WHERE email = 'alice@example.com' AND password = 'MySecretPassword123' AND phone_e164 = '+6281234567890'";
        $sanitized = $sanitizer->sanitizeSql($sql);

        $this->assertStringNotContainsString('alice@example.com', $sanitized);
        $this->assertStringNotContainsString('MySecretPassword123', $sanitized);
        $this->assertStringNotContainsString('6281234567890', $sanitized);
        $this->assertStringContainsString('[REDACTED_EMAIL]', $sanitized);

        $explain = [
            ['detail' => "SEARCH users USING INDEX users_email_unique (email='bob@example.com')"],
        ];
        $cleanExplain = $sanitizer->sanitizeExplainOutput($explain);
        $this->assertStringNotContainsString('bob@example.com', $cleanExplain[0]['detail']);
    }

    public function test_ast_validator_rejects_mutations_and_executes_explain_inside_rollback_sandbox(): void
    {
        $validator = new DatabaseQueryAstValidator;

        $validSelect = $validator->validate('SELECT id, name FROM users LIMIT 5');
        $this->assertTrue($validSelect['valid']);

        $validCte = $validator->validate('WITH active_users AS (SELECT id FROM users) SELECT * FROM active_users');
        $this->assertTrue($validCte['valid']);

        $rejectedQueries = [
            'DELETE FROM users',
            'UPDATE users SET name = "hacked"',
            'DROP TABLE users',
            'SELECT 1; DROP TABLE users',
            'DO $$ BEGIN PERFORM 1; END $$',
            'SELECT pg_terminate_backend(123)',
            'PRAGMA table_info(users)',
        ];

        foreach ($rejectedQueries as $badSql) {
            $res = $validator->validate($badSql);
            $this->assertFalse($res['valid'], "Query should have been rejected: {$badSql}");
        }

        $service = app(DatabaseMonitorService::class);
        $txLevelBefore = DB::transactionLevel();
        $explainRes = $service->explainReadOnly("SELECT id, email FROM users WHERE email = 'secret@example.com'");

        $this->assertTrue($explainRes['ok']);
        $this->assertSame($txLevelBefore, DB::transactionLevel());
        $this->assertStringNotContainsString('secret@example.com', $explainRes['sql']);
    }

    public function test_database_monitor_anomaly_alert_triggers_with_cooldown_and_zero_cache_flush(): void
    {
        $service = app(DatabaseMonitorService::class);

        $snapshot1 = DbMonitorSnapshot::create([
            'connection_name' => 'pgsql',
            'active_connections' => 90,
            'max_connections' => 100,
            'cache_hit_ratio' => 99.5,
            'deadlocks_count' => 2,
            'database_size_bytes' => 102400,
            'captured_at' => now(),
        ]);

        $alerts1 = $service->evaluateAnomalies($snapshot1);
        $this->assertContains('connection_pool_high', $alerts1);
        $this->assertContains('deadlocks_detected', $alerts1);

        $notifCountAfterFirst = Notification::where('user_id', $this->superAdmin->id)
            ->where('category', 'database_anomaly')
            ->count();
        $this->assertSame(2, $notifCountAfterFirst);

        // Second snapshot within cooldown window must NOT emit duplicate alerts
        $snapshot2 = DbMonitorSnapshot::create([
            'connection_name' => 'pgsql',
            'active_connections' => 95,
            'max_connections' => 100,
            'cache_hit_ratio' => 99.5,
            'deadlocks_count' => 3,
            'database_size_bytes' => 102400,
            'captured_at' => now(),
        ]);

        $alerts2 = $service->evaluateAnomalies($snapshot2);
        $this->assertSame([], $alerts2);

        $notifCountAfterSecond = Notification::where('user_id', $this->superAdmin->id)
            ->where('category', 'database_anomaly')
            ->count();
        $this->assertSame(2, $notifCountAfterSecond);

        // Ensure DatabaseMonitorService source code contains ZERO Cache::flush() calls
        $source = file_get_contents(app_path('Platform/System/Database/DatabaseMonitorService.php'));
        $this->assertStringNotContainsString('Cache::flush(', (string) $source);
    }

    public function test_database_monitor_component_hides_pg_tabs_on_sqlite_and_enforces_sudo_mode(): void
    {
        $this->actingAs($this->regularUser);
        Livewire::test(DatabaseMonitor::class)->assertForbidden();

        $this->actingAs($this->superAdmin);

        // Attempting to open PG-only 'locks' tab on sqlite resets cleanly to 'overview'
        Livewire::test(DatabaseMonitor::class)
            ->assertStatus(200)
            ->assertDontSee('PG Locks &amp; Vacuum')
            ->call('changeTab', 'locks')
            ->assertSet('activeTab', 'overview')
            ->set('explainSql', 'DELETE FROM users')
            ->call('runExplain')
            ->assertSet('explainResult.ok', false);

        // Kill connection without active sudo mode prompts sudo modal (never executes unconfirmed)
        Livewire::test(DatabaseMonitor::class)
            ->call('requestKillConnection', 99999)
            ->assertSet('showSudoModal', true)
            ->set('sudoPassword', 'wrong-password')
            ->call('confirmSudoAction')
            ->assertHasErrors(['sudoPassword']);

        // Direct TableDatabaseStatistics vacuum also rejects without active sudo mode
        Livewire::test(TableDatabaseStatistics::class)
            ->call('triggerVacuum', 'public', 'users')
            ->assertSet('showSudoModal', true);

        // Direct killConnection / triggerVacuum / executeVacuum bypasses without sudo mode MUST throw 403
        Livewire::test(DatabaseMonitor::class)
            ->call('killConnection', 99999)
            ->assertForbidden();

        Livewire::test(DatabaseMonitor::class)
            ->call('triggerVacuum', 'public', 'users', true)
            ->assertForbidden();

        Livewire::test(TableDatabaseStatistics::class)
            ->call('executeVacuum', ['schema' => 'public', 'table' => 'users'])
            ->assertForbidden();

        // Expired (>10-minute) sudo mode is also rejected with 403
        session([SudoModeService::SESSION_KEY => now()->subMinutes(11)->getTimestamp()]);
        Livewire::test(DatabaseMonitor::class)
            ->call('killConnection', 99999)
            ->assertForbidden();

        Livewire::test(DatabaseMonitor::class)
            ->call('triggerVacuum', 'public', 'users', true)
            ->assertForbidden();

        // Confirm sudo session and verify SudoModeService becomes active for 10 minutes
        app(SudoModeService::class)->confirmWithPassword($this->superAdmin, 'password');
        $this->assertTrue(app(SudoModeService::class)->isActive());
    }

    public function test_spatie_backup_creates_real_encrypted_zip_with_sha256_and_cli_restore_verifies_it(): void
    {
        $tempSqlite = sys_get_temp_dir().'/xproject_backup_src_'.uniqid().'.sqlite';
        file_put_contents($tempSqlite, '');
        $pdo = new \PDO('sqlite:'.$tempSqlite);
        $pdo->exec('CREATE TABLE sample_items (id INTEGER PRIMARY KEY, name TEXT)');
        $pdo->exec("INSERT INTO sample_items (name) VALUES ('verified-row')");
        unset($pdo);

        $tempRestoreTarget = sys_get_temp_dir().'/xproject_restore_target_'.uniqid().'.sqlite';
        file_put_contents($tempRestoreTarget, '');

        config([
            'database.connections.sqlite_backup_src' => [
                'driver' => 'sqlite',
                'database' => $tempSqlite,
                'prefix' => '',
            ],
            'backup.backup.source.databases' => ['sqlite_backup_src'],
            'backup.backup.password' => 'SecretArchivePass#2026',
            'backup.backup.encryption' => 'aes256',
            'platform.backup.archive_password' => 'SecretArchivePass#2026',
        ]);

        try {
            $service = app(BackupService::class);
            $backup = $service->createDatabaseBackup('manual', $this->superAdmin->id, 'database');
            $completed = $service->executeDatabaseBackup($backup);

            $this->assertSame('completed', $completed->status);
            $this->assertTrue($completed->is_encrypted);
            $this->assertGreaterThan(0, $completed->size_bytes);
            $this->assertNotEmpty($completed->sha256_checksum);
            $this->assertSame(64, strlen((string) $completed->sha256_checksum));

            $diskPath = Storage::disk($completed->disk)->path($completed->path);
            $this->assertFileExists($diskPath);

            // Verify ZIP file entries are genuinely encrypted (skip directory entries)
            $zip = new ZipArchive;
            $this->assertTrue($zip->open($diskPath) === true);
            $encryptedFileCount = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                $this->assertNotFalse($stat);
                if (! str_ends_with((string) $stat['name'], '/')) {
                    $this->assertSame(ZipArchive::EM_AES_256, (int) ($stat['encryption_method'] ?? 0));
                    $encryptedFileCount++;
                }
            }
            $this->assertGreaterThan(0, $encryptedFileCount);
            $zip->close();

            // Verify CLI dry-run succeeds
            $this->artisan('platform:backup-restore', [
                'backup_id' => $completed->id,
                '--dry-run' => true,
            ])->assertExitCode(0);

            // Seed pre-existing data on restore target so we can verify pre-restore safety snapshot captures it
            $preRestorePdo = new \PDO('sqlite:'.$tempRestoreTarget);
            $preRestorePdo->exec('CREATE TABLE before_restore_marker (id INTEGER PRIMARY KEY, note TEXT)');
            $preRestorePdo->exec("INSERT INTO before_restore_marker (note) VALUES ('pre-restore-state')");
            unset($preRestorePdo);

            // Verify CLI actual restore onto a separate sqlite target connection creates a safety snapshot
            config([
                'database.connections.sqlite_restore_target' => [
                    'driver' => 'sqlite',
                    'database' => $tempRestoreTarget,
                    'prefix' => '',
                ],
            ]);

            $beforeSnapshots = glob(storage_path('app/backups/pre-restore-sqlite_restore_target-*.sqlite')) ?: [];

            $this->artisan('platform:backup-restore', [
                'backup_id' => $completed->id,
                '--connection' => 'sqlite_restore_target',
                '--force' => true,
            ])->assertExitCode(0);

            $afterSnapshots = glob(storage_path('app/backups/pre-restore-sqlite_restore_target-*.sqlite')) ?: [];
            $createdSnapshots = array_values(array_diff($afterSnapshots, $beforeSnapshots));
            $this->assertCount(1, $createdSnapshots);
            $this->assertFileExists($createdSnapshots[0]);

            $snapshotPdo = new \PDO('sqlite:'.$createdSnapshots[0]);
            $markerNote = $snapshotPdo->query('SELECT note FROM before_restore_marker LIMIT 1')->fetchColumn();
            $this->assertSame('pre-restore-state', $markerNote);
            unset($snapshotPdo);

            $restoredPdo = new \PDO('sqlite:'.$tempRestoreTarget);
            $count = (int) $restoredPdo->query('SELECT COUNT(*) FROM sample_items')->fetchColumn();
            $this->assertSame(1, $count);
            unset($restoredPdo);

            // Verify --skip-safety-snapshot bypasses creating another snapshot
            file_put_contents($tempRestoreTarget, '');
            $beforeSkip = glob(storage_path('app/backups/pre-restore-sqlite_restore_target-*.sqlite')) ?: [];

            $this->artisan('platform:backup-restore', [
                'backup_id' => $completed->id,
                '--connection' => 'sqlite_restore_target',
                '--force' => true,
                '--skip-safety-snapshot' => true,
            ])->assertExitCode(0);

            $afterSkip = glob(storage_path('app/backups/pre-restore-sqlite_restore_target-*.sqlite')) ?: [];
            $this->assertSame($beforeSkip, $afterSkip);

            // Cleanup created backup archive
            $service->delete($completed);
        } finally {
            @unlink($tempSqlite);
            @unlink($tempRestoreTarget);
            foreach (glob(storage_path('app/backups/pre-restore-sqlite_restore_target-*.sqlite')) ?: [] as $snapFile) {
                @unlink($snapFile);
            }
        }
    }

    public function test_upload_backup_to_cloud_job_fails_explicitly_without_dummy_fallback(): void
    {
        Storage::fake('local');

        $connection = CloudStorageConnection::create([
            'name' => 'Local Vault',
            'driver' => 'local',
            'is_default' => true,
            'is_active' => true,
            'root_folder' => 'vault-backups',
            'credentials_encrypted' => ['disk' => 'local'],
        ]);

        $missingBackup = Backup::create([
            'backup_type' => 'database',
            'strategy' => 'manual',
            'filename' => 'missing_archive.zip',
            'path' => 'projectstarter/missing_archive.zip',
            'disk' => 'local',
            'status' => 'completed',
            'size_bytes' => 500,
            'sha256_checksum' => str_repeat('a', 64),
            'created_by' => $this->superAdmin->id,
        ]);

        $uploadId = DB::table('cloud_storage_uploads')->insertGetId([
            'connection_id' => $connection->id,
            'subject_type' => Backup::class,
            'subject_id' => (string) $missingBackup->id,
            'local_path' => $missingBackup->path,
            'remote_path' => $missingBackup->filename,
            'size_bytes' => 500,
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $job = new TrackedUploadBackupToCloudJob($uploadId, $missingBackup->id, $connection->id);

        try {
            $job->handle(app(CloudStorageManager::class), app(BackupService::class));
            $this->fail('Expected RuntimeException when source backup archive is missing.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('tidak ditemukan', $e->getMessage());
        }

        $this->assertDatabaseHas('cloud_storage_uploads', [
            'id' => $uploadId,
            'status' => 'failed',
        ]);

        $this->assertStringNotContainsString(
            'dummy backup data',
            (string) file_get_contents(app_path('Jobs/Tracked/UploadBackupToCloudJob.php'))
        );
        $this->assertStringNotContainsString(
            'dummy backup data',
            (string) file_get_contents(app_path('Jobs/CloudStorage/UploadBackupToCloudJob.php'))
        );
        $this->assertTrue(class_exists(LegacyUploadBackupToCloudJob::class));
    }

    public function test_upload_backup_to_cloud_job_rejects_empty_and_tampered_archives(): void
    {
        Storage::fake('local');

        $connection = CloudStorageConnection::create([
            'name' => 'Local Vault Tamper Check',
            'driver' => 'local',
            'is_default' => false,
            'is_active' => true,
            'root_folder' => 'vault-backups',
            'credentials_encrypted' => ['disk' => 'local'],
        ]);

        // 1. 0-byte archive rejected
        $emptyPath = 'projectstarter/empty_archive.zip';
        Storage::disk('local')->put($emptyPath, '');
        $emptyBackup = Backup::create([
            'backup_type' => 'database',
            'strategy' => 'manual',
            'filename' => 'empty_archive.zip',
            'path' => $emptyPath,
            'disk' => 'local',
            'status' => 'completed',
            'size_bytes' => 0,
            'sha256_checksum' => hash('sha256', ''),
            'created_by' => $this->superAdmin->id,
        ]);
        $emptyUploadId = DB::table('cloud_storage_uploads')->insertGetId([
            'connection_id' => $connection->id,
            'subject_type' => Backup::class,
            'subject_id' => (string) $emptyBackup->id,
            'local_path' => $emptyPath,
            'remote_path' => 'empty_archive.zip',
            'size_bytes' => 0,
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        try {
            (new TrackedUploadBackupToCloudJob($emptyUploadId, $emptyBackup->id, $connection->id))
                ->handle(app(CloudStorageManager::class), app(BackupService::class));
            $this->fail('Expected RuntimeException for 0-byte backup archive.');
        } catch (RuntimeException) {
            $this->assertDatabaseHas('cloud_storage_uploads', ['id' => $emptyUploadId, 'status' => 'failed']);
            $this->assertFalse(Storage::disk('local')->exists('vault-backups/empty_archive.zip'));
        }

        // 2. Checksum mismatch (tampered archive) rejected before upload
        $tamperedPath = 'projectstarter/tampered_archive.zip';
        Storage::disk('local')->put($tamperedPath, 'tampered-bytes');
        $tamperedBackup = Backup::create([
            'backup_type' => 'database',
            'strategy' => 'manual',
            'filename' => 'tampered_archive.zip',
            'path' => $tamperedPath,
            'disk' => 'local',
            'status' => 'completed',
            'size_bytes' => 14,
            'sha256_checksum' => str_repeat('b', 64),
            'created_by' => $this->superAdmin->id,
        ]);
        $tamperedUploadId = DB::table('cloud_storage_uploads')->insertGetId([
            'connection_id' => $connection->id,
            'subject_type' => Backup::class,
            'subject_id' => (string) $tamperedBackup->id,
            'local_path' => $tamperedPath,
            'remote_path' => 'tampered_archive.zip',
            'size_bytes' => 14,
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        try {
            (new TrackedUploadBackupToCloudJob($tamperedUploadId, $tamperedBackup->id, $connection->id))
                ->handle(app(CloudStorageManager::class), app(BackupService::class));
            $this->fail('Expected RuntimeException for tampered checksum backup archive.');
        } catch (RuntimeException) {
            $this->assertDatabaseHas('cloud_storage_uploads', ['id' => $tamperedUploadId, 'status' => 'failed']);
            $this->assertFalse(Storage::disk('local')->exists('vault-backups/tampered_archive.zip'));
        }
    }

    public function test_db_monitor_snapshot_command_is_scheduled_and_captures_snapshot(): void
    {
        $events = app(Schedule::class)->events();
        $snapshotEvent = collect($events)->first(
            fn ($event): bool => str_contains((string) ($event->command ?? ''), 'db:monitor-snapshot')
        );

        $this->assertNotNull($snapshotEvent, 'db:monitor-snapshot must be scheduled in routes/console.php');
        $this->assertSame('*/5 * * * *', (string) $snapshotEvent->expression);

        $this->artisan('db:monitor-snapshot')->assertExitCode(0);
        $this->assertDatabaseCount('db_monitor_snapshots', 1);
    }

    public function test_backup_failure_alerts_super_admins_with_cooldown_via_service_and_spatie_event(): void
    {
        // 1. Spatie BackupHasFailed event triggers SUPER-ADMIN alert with anti-spam cooldown
        event(new BackupHasFailed(new \Exception('Simulated pg_dump failure'), 'local', 'projectstarter'));

        $afterFirstEvent = Notification::where('user_id', $this->superAdmin->id)
            ->where('category', 'backup_failure')
            ->count();
        $this->assertSame(1, $afterFirstEvent);

        // Second identical event within cooldown must NOT spam duplicate notifications
        event(new BackupHasFailed(new \Exception('Simulated pg_dump failure again'), 'local', 'projectstarter'));

        $afterSecondEvent = Notification::where('user_id', $this->superAdmin->id)
            ->where('category', 'backup_failure')
            ->count();
        $this->assertSame(1, $afterSecondEvent);

        // 2. BackupService::executeDatabaseBackup() catch block also triggers SUPER-ADMIN alert on failure
        config([
            'backup.backup.source.databases' => ['nonexistent_db_connection_for_test'],
        ]);

        $service = app(BackupService::class);
        $backup = $service->createDatabaseBackup('manual', $this->superAdmin->id, 'database');

        try {
            $service->executeDatabaseBackup($backup);
            $this->fail('Expected exception when database connection does not exist.');
        } catch (\Throwable) {
        }

        $this->assertDatabaseHas('backups', [
            'id' => $backup->id,
            'status' => 'failed',
        ]);

        $afterServiceFailure = Notification::where('user_id', $this->superAdmin->id)
            ->where('category', 'backup_failure')
            ->count();
        $this->assertSame(2, $afterServiceFailure);
    }

    public function test_backup_completed_triggers_cloud_upload_listener_using_cloud_storage_connections(): void
    {
        Storage::fake('local');
        Queue::fake();

        $payload = 'zip-bytes-for-tracked-cloud-upload';
        Storage::disk('local')->put('projectstarter/auto_upload_test.zip', $payload);

        $connection = CloudStorageConnection::create([
            'name' => 'Auto Upload Default Vault',
            'driver' => 'local',
            'is_default' => true,
            'is_active' => true,
            'root_folder' => 'auto-vault',
            'credentials_encrypted' => [
                'disk' => 'local',
                'settings' => [
                    'upload_policy' => ['auto_upload' => true],
                ],
            ],
        ]);

        $backup = Backup::create([
            'backup_type' => 'database',
            'strategy' => 'manual',
            'filename' => 'auto_upload_test.zip',
            'path' => 'projectstarter/auto_upload_test.zip',
            'disk' => 'local',
            'status' => 'completed',
            'size_bytes' => strlen($payload),
            'sha256_checksum' => hash('sha256', $payload),
            'created_by' => $this->superAdmin->id,
        ]);

        event(new BackupCompleted((int) $backup->id));

        $this->assertDatabaseHas('cloud_storage_uploads', [
            'connection_id' => $connection->id,
            'subject_type' => Backup::class,
            'subject_id' => (string) $backup->id,
            'status' => 'pending',
        ]);

        $uploadRow = DB::table('cloud_storage_uploads')
            ->where('connection_id', $connection->id)
            ->where('subject_id', (string) $backup->id)
            ->first();
        $this->assertNotNull($uploadRow);

        Queue::assertPushedOn('backups', TrackedUploadBackupToCloudJob::class, function (TrackedUploadBackupToCloudJob $job) use ($uploadRow, $backup, $connection): bool {
            return (int) $job->uploadId === (int) $uploadRow->id
                && (int) $job->backupId === (int) $backup->id
                && (int) $job->connectionId === (int) $connection->id;
        });

        // Verify TrackedUploadBackupToCloudJob::handle() runs cleanly end-to-end with the dispatched constructor arguments
        (new TrackedUploadBackupToCloudJob($uploadRow->id, $backup->id, $connection->id))
            ->handle(app(CloudStorageManager::class), app(BackupService::class));

        $this->assertDatabaseHas('cloud_storage_uploads', [
            'id' => $uploadRow->id,
            'status' => 'completed',
        ]);
        $this->assertDatabaseHas('backups', [
            'id' => $backup->id,
            'cloud_connection_id' => $connection->id,
            'cloud_upload_status' => 'completed',
        ]);
        $this->assertTrue(Storage::disk('local')->exists('auto-vault/auto_upload_test.zip'));
    }

    public function test_policies_and_platform_core_policy_mappings_support_explicit_permissions(): void
    {
        $this->assertInstanceOf(BackupPolicy::class, Gate::getPolicyFor(Backup::class));
        $this->assertInstanceOf(ScheduledTaskLogPolicy::class, Gate::getPolicyFor(ScheduledTaskLog::class));
        $this->assertInstanceOf(SystemManagementPolicy::class, Gate::getPolicyFor(SystemManagement::class));
        $this->assertInstanceOf(DatabaseMonitorPolicy::class, Gate::getPolicyFor(DbMonitorSnapshot::class));

        $backupViewPerm = Permission::firstOrCreate(['name' => 'system.backup.view', 'guard_name' => 'web']);
        $backupManagePerm = Permission::firstOrCreate(['name' => 'system.backup.manage', 'guard_name' => 'web']);
        $dbViewPerm = Permission::firstOrCreate(['name' => 'system.database.view', 'guard_name' => 'web']);
        $dbManagePerm = Permission::firstOrCreate(['name' => 'system.database.manage', 'guard_name' => 'web']);

        // Plain ADMIN without explicit backup permissions must NOT pass BackupPolicy (no hardcoded ADMIN bypass)
        $plainAdmin = User::factory()->create(['status_account' => 1]);
        $plainAdmin->syncRoles(['ADMIN']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->assertFalse(Gate::forUser($plainAdmin)->allows('viewAny', Backup::class));
        $this->assertFalse(Gate::forUser($plainAdmin)->allows('delete', Backup::class));

        // Delegated backup viewer: viewAny/view allowed, delete/create/restore denied
        $backupViewerRole = Role::firstOrCreate(['name' => 'BACKUP-VIEWER', 'guard_name' => 'web'], ['level' => 20]);
        $backupViewerRole->syncPermissions([$backupViewPerm]);
        $backupViewer = User::factory()->create(['status_account' => 1]);
        $backupViewer->syncRoles([$backupViewerRole]);
        app(UnifiedAuthorizationService::class)->invalidateAllCache();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->assertTrue(Gate::forUser($backupViewer)->allows('viewAny', Backup::class));
        $this->assertTrue(Gate::forUser($backupViewer)->allows('view', Backup::class));
        $this->assertFalse(Gate::forUser($backupViewer)->allows('create', Backup::class));
        $this->assertFalse(Gate::forUser($backupViewer)->allows('delete', Backup::class));
        $this->assertFalse(Gate::forUser($backupViewer)->allows('restore', Backup::class));

        // Delegated backup manager: create/delete/restore allowed
        $backupManagerRole = Role::firstOrCreate(['name' => 'BACKUP-MANAGER', 'guard_name' => 'web'], ['level' => 30]);
        $backupManagerRole->syncPermissions([$backupManagePerm]);
        $backupManager = User::factory()->create(['status_account' => 1]);
        $backupManager->syncRoles([$backupManagerRole]);
        app(UnifiedAuthorizationService::class)->invalidateAllCache();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->assertTrue(Gate::forUser($backupManager)->allows('viewAny', Backup::class));
        $this->assertTrue(Gate::forUser($backupManager)->allows('create', Backup::class));
        $this->assertTrue(Gate::forUser($backupManager)->allows('delete', Backup::class));
        $this->assertTrue(Gate::forUser($backupManager)->allows('restore', Backup::class));

        // Delegated database monitor viewer vs manager
        $dbViewerRole = Role::firstOrCreate(['name' => 'DB-VIEWER', 'guard_name' => 'web'], ['level' => 20]);
        $dbViewerRole->syncPermissions([$dbViewPerm]);
        $dbViewer = User::factory()->create(['status_account' => 1]);
        $dbViewer->syncRoles([$dbViewerRole]);
        app(UnifiedAuthorizationService::class)->invalidateAllCache();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->assertTrue(Gate::forUser($dbViewer)->allows('viewAny', DbMonitorSnapshot::class));
        $this->assertTrue(Gate::forUser($dbViewer)->allows('view', DbMonitorSnapshot::class));
        $this->assertFalse(Gate::forUser($dbViewer)->allows('manage', DbMonitorSnapshot::class));
        $this->assertFalse(Gate::forUser($dbViewer)->allows('killConnection', DbMonitorSnapshot::class));
        $this->assertFalse(Gate::forUser($dbViewer)->allows('vacuum', DbMonitorSnapshot::class));

        $dbManagerRole = Role::firstOrCreate(['name' => 'DB-MANAGER', 'guard_name' => 'web'], ['level' => 30]);
        $dbManagerRole->syncPermissions([$dbManagePerm]);
        $dbManager = User::factory()->create(['status_account' => 1]);
        $dbManager->syncRoles([$dbManagerRole]);
        app(UnifiedAuthorizationService::class)->invalidateAllCache();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->assertTrue(Gate::forUser($dbManager)->allows('viewAny', DbMonitorSnapshot::class));
        $this->assertTrue(Gate::forUser($dbManager)->allows('manage', DbMonitorSnapshot::class));
        $this->assertTrue(Gate::forUser($dbManager)->allows('killConnection', DbMonitorSnapshot::class));
        $this->assertTrue(Gate::forUser($dbManager)->allows('vacuum', DbMonitorSnapshot::class));
    }
}
