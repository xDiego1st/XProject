<?php

namespace Tests\Unit\Services;

use App\Models\Backup;
use App\Models\User;
use App\Services\System\BackupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BackupServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_database_backup_record()
    {
        $user = User::factory()->create();
        $service = new BackupService;
        $backup = $service->createDatabaseBackup('manual', $user->id);

        $this->assertInstanceOf(Backup::class, $backup);
        $this->assertEquals('database', $backup->type);
        $this->assertEquals('manual', $backup->strategy);
        $this->assertEquals('pending', $backup->status);
        $this->assertDatabaseHas('backups', [
            'id' => $backup->id,
            'status' => 'pending',
        ]);
    }

    public function test_get_statistics()
    {
        $user = User::factory()->create();
        Backup::create([
            'type' => 'database',
            'strategy' => 'manual',
            'filename' => 'backup1.sql.gz',
            'path' => 'backups/database/backup1.sql.gz',
            'disk' => 'local',
            'status' => 'completed',
            'size_bytes' => 1024,
            'created_by' => $user->id,
        ]);
        Backup::create([
            'type' => 'database',
            'strategy' => 'manual',
            'filename' => 'backup2.sql.gz',
            'path' => 'backups/database/backup2.sql.gz',
            'disk' => 'local',
            'status' => 'failed',
            'created_by' => $user->id,
        ]);

        $service = new BackupService;
        $stats = $service->getStatistics();

        $this->assertEquals(1, $stats['total_backups']);
        $this->assertEquals(1024, $stats['total_size']);
        $this->assertEquals(1, $stats['failed_count']);
    }
}
