<?php

declare(strict_types=1);

namespace Tests\Feature\System;

use App\Jobs\Tracked\BulkBackupDeleteJob;
use App\Livewire\System\BackupCenter;
use App\Models\User;
use App\Platform\Iam\UnifiedAuthorizationService;
use App\Platform\System\Backup\Backup;
use App\Platform\System\Backup\BackupService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class BackupCenterTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_backup_center_component_renders_for_authorized_user_without_web_restore_ui(): void
    {
        $this->actingAs($this->superAdmin);

        Livewire::test(BackupCenter::class)
            ->assertStatus(200)
            ->assertSee('Backup Center')
            ->assertSee('php artisan platform:backup-restore')
            ->assertDontSee('wire:click.prevent="restoreBackup');

        $this->assertFalse(method_exists(BackupCenter::class, 'restoreBackup'));
        $this->assertFalse(method_exists(BackupCenter::class, 'executeRestoreBackup'));
    }

    public function test_regular_user_is_forbidden_from_backup_center(): void
    {
        $this->actingAs($this->regularUser);

        Livewire::test(BackupCenter::class)
            ->assertForbidden();
    }

    public function test_backup_center_verifies_checksum_and_streams_authorized_download(): void
    {
        Storage::fake('local');
        $archivePath = 'projectstarter/test_backup.zip';
        $payload = 'PK-real-test-archive-payload';
        Storage::disk('local')->put($archivePath, $payload);
        $sha256 = hash('sha256', $payload);

        $backup = Backup::create([
            'backup_type' => 'database',
            'strategy' => 'manual',
            'filename' => 'test_backup.zip',
            'path' => $archivePath,
            'disk' => 'local',
            'status' => 'completed',
            'size_bytes' => strlen($payload),
            'size_human' => strlen($payload).' B',
            'sha256_checksum' => $sha256,
            'is_encrypted' => false,
            'created_by' => $this->superAdmin->id,
        ]);

        $this->actingAs($this->superAdmin);

        Livewire::test(BackupCenter::class)
            ->call('verifyChecksum', $backup->id)
            ->assertSet('lastVerification.valid', true)
            ->assertSet('lastVerification.actual', $sha256)
            ->call('downloadBackup', $backup->id)
            ->assertFileDownloaded('test_backup.zip');

        // Tamper file on disk -> verifyChecksum must detect mismatch
        Storage::disk('local')->put($archivePath, $payload.'-tampered');

        Livewire::test(BackupCenter::class)
            ->call('verifyChecksum', $backup->id)
            ->assertSet('lastVerification.valid', false);
    }

    public function test_cloud_connection_creation_requires_10_minute_sudo_mode(): void
    {
        $this->actingAs($this->superAdmin);

        // Without sudo password or active sudo session -> rejected with validation error
        Livewire::test(BackupCenter::class)
            ->call('openCloudConnectionModal')
            ->set('connName', 'MinIO Backup')
            ->set('connDriver', 's3')
            ->set('connBucket', 'backups')
            ->call('saveCloudConnection')
            ->assertHasErrors(['sudoPassword']);

        $this->assertDatabaseMissing('cloud_storage_connections', [
            'name' => 'MinIO Backup',
        ]);

        // With valid password -> activates 10-minute sudo mode & persists connection
        Livewire::test(BackupCenter::class)
            ->call('openCloudConnectionModal')
            ->set('connName', 'MinIO Backup')
            ->set('connDriver', 's3')
            ->set('connBucket', 'backups')
            ->set('connSecret', 'super-secret-key')
            ->set('sudoPassword', 'password')
            ->call('saveCloudConnection')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('cloud_storage_connections', [
            'name' => 'MinIO Backup',
            'driver' => 's3',
        ]);
    }

    public function test_backup_center_bulk_delete_dispatches_async_tracked_job_and_honors_gmail_excluded_ids(): void
    {
        Storage::fake('local');

        $backups = [];
        for ($i = 1; $i <= 4; $i++) {
            $path = "projectstarter/bulk_test_{$i}.zip";
            Storage::disk('local')->put($path, "archive-{$i}");
            $backups[$i] = Backup::create([
                'backup_type' => 'database',
                'strategy' => 'manual',
                'filename' => "bulk_test_{$i}.zip",
                'path' => $path,
                'disk' => 'local',
                'status' => 'completed',
                'size_bytes' => 9,
                'sha256_checksum' => hash('sha256', "archive-{$i}"),
                'created_by' => $this->superAdmin->id,
            ]);
        }

        // 1. User with view-only permission can open BackupCenter, but is forbidden from bulk delete
        $viewPerm = Permission::firstOrCreate(['name' => 'system.backup.view', 'guard_name' => 'web']);
        $viewerRole = Role::firstOrCreate(['name' => 'BACKUP-VIEWER', 'guard_name' => 'web'], ['level' => 20]);
        $viewerRole->syncPermissions([$viewPerm]);
        $viewer = User::factory()->create(['status_account' => 1]);
        $viewer->syncRoles([$viewerRole]);
        app(UnifiedAuthorizationService::class)->invalidateAllCache();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->actingAs($viewer);
        Livewire::test(BackupCenter::class)
            ->assertStatus(200)
            ->call('executeBulkDeleteBackups', [$backups[1]->id])
            ->assertForbidden();

        // 2. Super-admin bulk delete dispatches async TrackedJob (BulkBackupDeleteJob) with excluded_ids
        $this->actingAs($this->superAdmin);
        Queue::fake();

        Livewire::test(BackupCenter::class)
            ->call('loadDataInit')
            ->set('bulkAction', 'delete')
            ->call('selectAllMatchingRecords')
            ->set('excludedIds', [(string) $backups[2]->id])
            ->call('executeBulkDeleteBackups', 'ALL_MATCHING')
            ->assertSet('selectAllMatching', false)
            ->assertSet('excludedIds', []);

        Queue::assertPushed(BulkBackupDeleteJob::class, function (BulkBackupDeleteJob $job) use ($backups): bool {
            return $job->isAllMatching === true
                && $job->ids === []
                && ($job->filterCriteria['excluded_ids'] ?? []) === [$backups[2]->id]
                && $job->token !== '';
        });

        // 3. Running BulkBackupDeleteJob deletes 1, 3, 4 while preserving excluded #2 and logs ScheduledTaskLog
        $job = new BulkBackupDeleteJob(
            ids: [],
            isAllMatching: true,
            filterCriteria: ['excluded_ids' => [$backups[2]->id]],
            actorId: $this->superAdmin->id,
            token: 'test-bulk-backup-delete-token',
        );
        $job->handle(app(BackupService::class));

        $this->assertSoftDeleted('backups', ['id' => $backups[1]->id]);
        $this->assertDatabaseHas('backups', ['id' => $backups[2]->id, 'deleted_at' => null]);
        $this->assertSoftDeleted('backups', ['id' => $backups[3]->id]);
        $this->assertSoftDeleted('backups', ['id' => $backups[4]->id]);

        $this->assertFalse(Storage::disk('local')->exists($backups[1]->path));
        $this->assertTrue(Storage::disk('local')->exists($backups[2]->path));

        $this->assertDatabaseHas('scheduled_task_logs', [
            'status' => 'success',
            'command_name' => 'backup:bulk-delete --scope=all_matching --total=3',
        ]);
    }
}
