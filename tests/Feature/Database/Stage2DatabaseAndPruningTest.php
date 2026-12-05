<?php

declare(strict_types=1);

namespace Tests\Feature\Database;

use App\Models\Media;
use App\Models\NotificationDelivery;
use App\Models\User;
use App\Platform\Auth\Models\PasswordResetOtp;
use App\Platform\System\Backup\Backup;
use App\Platform\System\Database\DbMonitorSnapshot;
use App\Platform\System\Database\DbSlowQueryLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class Stage2DatabaseAndPruningTest extends TestCase
{
    use RefreshDatabase;

    public function test_stage2_performance_indexes_exist_on_key_tables(): void
    {
        $expected = [
            'service_catalogs' => ['idx_service_catalogs_parent_id', 'idx_service_catalogs_form_id'],
            'form_submission_values' => ['idx_fsv_submission_id'],
            'form_sections' => ['idx_form_sections_form_ordering'],
            'form_fields' => ['idx_form_fields_section_ordering', 'idx_form_fields_parent_ordering'],
            'form_submissions' => ['idx_form_submissions_version_id', 'idx_form_submissions_submitted_by'],
            'notification_user_reads' => ['idx_notif_user_reads_user_id'],
            'import_files' => ['idx_import_files_job_id'],
            'import_staging_rows' => ['idx_import_staging_job_id', 'idx_import_staging_job_row'],
            'scheduled_task_logs' => ['idx_scheduled_task_logs_created_at'],
            'backups' => ['idx_backups_cloud_connection_id'],
            'db_monitor_snapshots' => ['idx_db_snapshots_conn_captured'],
            'storage_quarantined_files' => ['idx_storage_quarantine_status_expires'],
        ];

        foreach ($expected as $table => $indexes) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            foreach ($indexes as $indexName) {
                $this->assertTrue(
                    Schema::hasIndex($table, $indexName),
                    "Expected index [{$indexName}] on table [{$table}] to exist."
                );
            }
        }
    }

    public function test_audit_ensure_partitions_command_runs_cleanly(): void
    {
        $exitCode = Artisan::call('audit:ensure-partitions', ['--months-ahead' => 2]);
        $this->assertSame(0, $exitCode);
    }

    public function test_mass_prunable_models_prune_expired_records_and_keep_recent_ones(): void
    {
        $oldSnapshot = DbMonitorSnapshot::create([
            'connection_name' => 'pgsql',
            'active_connections' => 5,
            'max_connections' => 100,
            'captured_at' => now()->subDays(45),
        ]);
        $freshSnapshot = DbMonitorSnapshot::create([
            'connection_name' => 'pgsql',
            'active_connections' => 5,
            'max_connections' => 100,
            'captured_at' => now()->subDays(2),
        ]);

        $oldSlow = DbSlowQueryLog::create([
            'connection_name' => 'pgsql',
            'query_hash' => sha1('old-slow'),
            'sql_fingerprint' => 'SELECT 1',
            'duration_ms' => 500,
            'calls_count' => 1,
            'mean_time_ms' => 500,
            'last_seen_at' => now()->subDays(45),
        ]);
        $oldSlow->forceFill(['created_at' => now()->subDays(45)])->saveQuietly();

        $freshSlow = DbSlowQueryLog::create([
            'connection_name' => 'pgsql',
            'query_hash' => sha1('fresh-slow'),
            'sql_fingerprint' => 'SELECT 2',
            'duration_ms' => 200,
            'calls_count' => 1,
            'mean_time_ms' => 200,
            'last_seen_at' => now(),
        ]);

        $user = User::factory()->create();
        $oldOtp = PasswordResetOtp::create([
            'challenge_id' => (string) Str::uuid(),
            'user_id' => $user->id,
            'purpose' => 'password_reset',
            'channel' => 'email',
            'otp_hash' => bcrypt('123456'),
            'destination_masked' => 'u***@example.test',
            'expires_at' => now()->subDays(14),
        ]);
        $freshOtp = PasswordResetOtp::create([
            'challenge_id' => (string) Str::uuid(),
            'user_id' => $user->id,
            'purpose' => 'password_reset',
            'channel' => 'email',
            'otp_hash' => bcrypt('654321'),
            'destination_masked' => 'u***@example.test',
            'expires_at' => now()->addMinutes(10),
        ]);

        $oldDelivery = NotificationDelivery::create([
            'user_id' => $user->id,
            'channel' => NotificationDelivery::CHANNEL_IN_APP,
            'idempotency_key' => 'old-delivery-'.Str::uuid(),
            'status' => NotificationDelivery::STATUS_SENT,
        ]);
        $oldDelivery->forceFill(['created_at' => now()->subDays(120)])->saveQuietly();

        $freshDelivery = NotificationDelivery::create([
            'user_id' => $user->id,
            'channel' => NotificationDelivery::CHANNEL_IN_APP,
            'idempotency_key' => 'fresh-delivery-'.Str::uuid(),
            'status' => NotificationDelivery::STATUS_SENT,
        ]);

        Artisan::call('model:prune', [
            '--model' => [
                DbMonitorSnapshot::class,
                DbSlowQueryLog::class,
                PasswordResetOtp::class,
                NotificationDelivery::class,
            ],
        ]);

        $this->assertDatabaseMissing('db_monitor_snapshots', ['id' => $oldSnapshot->id]);
        $this->assertDatabaseHas('db_monitor_snapshots', ['id' => $freshSnapshot->id]);
        $this->assertDatabaseMissing('db_slow_query_logs', ['id' => $oldSlow->id]);
        $this->assertDatabaseHas('db_slow_query_logs', ['id' => $freshSlow->id]);
        $this->assertDatabaseMissing('password_reset_otps', ['id' => $oldOtp->id]);
        $this->assertDatabaseHas('password_reset_otps', ['id' => $freshOtp->id]);
        $this->assertDatabaseMissing('notification_deliveries', ['id' => $oldDelivery->id]);
        $this->assertDatabaseHas('notification_deliveries', ['id' => $freshDelivery->id]);
    }

    public function test_backup_factory_creates_valid_backup_record(): void
    {
        $backup = Backup::factory()->create();
        $this->assertNotNull($backup->id);
        $this->assertSame('database', $backup->backup_type);
        $this->assertDatabaseHas('backups', ['id' => $backup->id]);
    }

    public function test_media_observer_soft_deletes_and_restores_user_media(): void
    {
        $user = User::factory()->create();

        $media = Media::create([
            'model_type' => User::class,
            'model_id' => (string) $user->id,
            'uuid' => (string) Str::uuid(),
            'collection_name' => 'documents',
            'name' => 'sample',
            'file_name' => 'sample.pdf',
            'mime_type' => 'application/pdf',
            'disk' => 'private',
            'conversions_disk' => 'private',
            'size' => 1024,
            'manipulations' => [],
            'custom_properties' => [],
            'generated_conversions' => [],
            'responsive_images' => [],
        ]);

        $user->delete();
        $this->assertSoftDeleted('media', ['id' => $media->id]);

        $user->restore();
        $this->assertNotSoftDeleted('media', ['id' => $media->id]);
    }
}
