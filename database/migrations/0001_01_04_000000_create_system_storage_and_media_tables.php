<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if (! Schema::hasTable('scheduled_task_logs')) {
            Schema::create('scheduled_task_logs', function (Blueprint $table) {
                $table->id();
                $table->string('command_name');
                $table->string('status', 30)->default('running');
                $table->unsignedInteger('duration_ms')->nullable();
                $table->integer('exit_code')->nullable();
                $table->text('output_excerpt')->nullable();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('finished_at')->nullable();
                $table->timestamps();

                $table->index(['command_name', 'started_at'], 'scheduled_task_logs_cmd_started_idx');
                $table->index(['status', 'started_at'], 'scheduled_task_logs_status_started_idx');
            });
        } else {
            if ($driver === 'pgsql' && Schema::hasColumn('scheduled_task_logs', 'command')) {
                DB::statement('ALTER TABLE scheduled_task_logs ALTER COLUMN command DROP NOT NULL');
            }

            Schema::table('scheduled_task_logs', function (Blueprint $table) {
                if (! Schema::hasColumn('scheduled_task_logs', 'command_name')) {
                    $table->string('command_name')->nullable()->after('id');
                }
                if (! Schema::hasColumn('scheduled_task_logs', 'duration_ms')) {
                    $table->unsignedInteger('duration_ms')->nullable()->after('status');
                }
                if (! Schema::hasColumn('scheduled_task_logs', 'exit_code')) {
                    $table->integer('exit_code')->nullable()->after('duration_ms');
                }
                if (! Schema::hasColumn('scheduled_task_logs', 'output_excerpt')) {
                    $table->text('output_excerpt')->nullable()->after('exit_code');
                }
                if (! Schema::hasColumn('scheduled_task_logs', 'started_at')) {
                    $table->timestamp('started_at')->nullable()->after('output_excerpt');
                }
                if (! Schema::hasColumn('scheduled_task_logs', 'finished_at')) {
                    $table->timestamp('finished_at')->nullable()->after('started_at');
                }
            });

            if (Schema::hasColumn('scheduled_task_logs', 'command')) {
                DB::table('scheduled_task_logs')
                    ->whereNull('command_name')
                    ->update([
                        'command_name' => DB::raw('command'),
                        'started_at' => DB::raw('COALESCE(started_at, created_at)'),
                        'finished_at' => DB::raw('COALESCE(finished_at, updated_at)'),
                    ]);
            }

            if ($driver === 'pgsql') {
                DB::statement('CREATE INDEX IF NOT EXISTS scheduled_task_logs_cmd_started_idx ON scheduled_task_logs (command_name, started_at)');
                DB::statement('CREATE INDEX IF NOT EXISTS scheduled_task_logs_status_started_idx ON scheduled_task_logs (status, started_at)');
            }
        }

        if (! Schema::hasTable('db_monitor_snapshots')) {
            Schema::create('db_monitor_snapshots', function (Blueprint $table) {
                $table->id();
                $table->string('connection_name', 50)->default('pgsql');
                $table->unsignedInteger('active_connections')->default(0);
                $table->unsignedInteger('max_connections')->default(0);
                $table->decimal('cache_hit_ratio', 5, 2)->nullable();
                $table->unsignedInteger('deadlocks_count')->default(0);
                $table->unsignedBigInteger('database_size_bytes')->default(0);
                $table->json('metrics')->nullable();
                $table->timestamp('captured_at')->index();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('db_slow_query_logs')) {
            Schema::create('db_slow_query_logs', function (Blueprint $table) {
                $table->id();
                $table->string('connection_name', 50)->default('pgsql');
                $table->char('query_hash', 64);
                $table->text('sql_fingerprint');
                $table->decimal('duration_ms', 12, 2)->index();
                $table->unsignedBigInteger('calls_count')->default(1);
                $table->decimal('mean_time_ms', 12, 2)->default(0)->index();
                $table->timestamp('last_seen_at');
                $table->timestamps();

                $table->index(['query_hash', 'last_seen_at'], 'db_slow_query_hash_seen_idx');
            });
        }

        // Reconcile legacy UUID/account_id cloud_storage_* staging tables cleanly if present
        if (Schema::hasTable('cloud_storage_connections') && Schema::hasColumn('cloud_storage_connections', 'account_id') && ! Schema::hasColumn('cloud_storage_connections', 'driver')) {
            Schema::dropIfExists('cloud_storage_logs');
            Schema::dropIfExists('cloud_storage_uploads');
            Schema::dropIfExists('cloud_storage_connections');
        }

        if (! Schema::hasTable('cloud_storage_connections')) {
            Schema::create('cloud_storage_connections', function (Blueprint $table) {
                $table->id();
                $table->string('name', 150);
                $table->string('driver', 30); // local | s3 | gdrive
                $table->boolean('is_default')->default(false)->index();
                $table->boolean('is_active')->default(true);
                $table->text('credentials_encrypted')->nullable();
                $table->string('root_folder', 255)->nullable();
                $table->timestamp('token_expires_at')->nullable();
                $table->string('health_status', 30)->default('unknown');
                $table->timestamp('last_checked_at')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['driver', 'is_active'], 'cloud_conn_driver_active_idx');
            });
        }

        if (! Schema::hasTable('cloud_storage_uploads')) {
            Schema::create('cloud_storage_uploads', function (Blueprint $table) {
                $table->id();
                $table->foreignId('connection_id')->constrained('cloud_storage_connections')->cascadeOnDelete();
                $table->string('subject_type', 150)->nullable();
                $table->string('subject_id', 100)->nullable();
                $table->string('local_path', 1000)->nullable();
                $table->string('remote_path', 1000)->nullable();
                $table->unsignedBigInteger('size_bytes')->default(0);
                $table->char('sha256_checksum', 64)->nullable();
                $table->string('status', 30)->default('pending')->index();
                $table->text('error_message')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();

                $table->index(['subject_type', 'subject_id'], 'cloud_uploads_subject_idx');
            });
        }

        if (! Schema::hasTable('backups')) {
            Schema::create('backups', function (Blueprint $table) {
                $table->id();
                $table->string('filename', 255);
                $table->string('disk', 50)->default('local');
                $table->text('path');
                $table->string('backup_type', 20)->default('database'); // database | full | media
                $table->string('strategy', 20)->default('manual');
                $table->unsignedBigInteger('size_bytes')->default(0);
                $table->string('size_human', 20)->nullable();
                $table->char('sha256_checksum', 64)->nullable();
                $table->boolean('is_encrypted')->default(false);
                $table->string('status', 20)->default('pending');
                $table->foreignId('cloud_connection_id')->nullable()->constrained('cloud_storage_connections')->nullOnDelete();
                $table->string('cloud_upload_status', 30)->nullable();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->unsignedInteger('duration_seconds')->default(0);
                $table->json('tables_included')->nullable();
                $table->json('metadata')->nullable();
                $table->text('error_message')->nullable();
                $table->date('retention_until')->nullable()->index();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['status', 'created_at'], 'backups_status_created_at_idx');
            });
        } else {
            Schema::table('backups', function (Blueprint $table) {
                if (! Schema::hasColumn('backups', 'backup_type')) {
                    $table->string('backup_type', 20)->default('database')->after('path');
                }
                if (! Schema::hasColumn('backups', 'sha256_checksum')) {
                    $table->char('sha256_checksum', 64)->nullable()->after('size_human');
                }
                if (! Schema::hasColumn('backups', 'is_encrypted')) {
                    $table->boolean('is_encrypted')->default(false)->after('sha256_checksum');
                }
                if (! Schema::hasColumn('backups', 'cloud_connection_id')) {
                    $table->foreignId('cloud_connection_id')->nullable()->after('status')->constrained('cloud_storage_connections')->nullOnDelete();
                }
                if (! Schema::hasColumn('backups', 'cloud_upload_status')) {
                    $table->string('cloud_upload_status', 30)->nullable()->after('cloud_connection_id');
                }
            });

            if (Schema::hasColumn('backups', 'type')) {
                DB::table('backups')->update([
                    'backup_type' => DB::raw("COALESCE(backup_type, type, 'database')"),
                ]);
            }
            if (Schema::hasColumn('backups', 'checksum')) {
                DB::table('backups')
                    ->whereNull('sha256_checksum')
                    ->whereNotNull('checksum')
                    ->update(['sha256_checksum' => DB::raw('checksum')]);
            }

            if ($driver === 'pgsql') {
                DB::statement('CREATE INDEX IF NOT EXISTS backups_status_created_at_idx ON backups (status, created_at)');
            }
        }

        if (! Schema::hasTable('storage_scan_histories')) {
            Schema::create('storage_scan_histories', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('scan_type', 20);
                $table->unsignedBigInteger('total_files_scanned')->default(0);
                $table->unsignedBigInteger('total_bytes_scanned')->default(0);
                $table->unsignedInteger('orphaned_files_count')->default(0);
                $table->unsignedBigInteger('orphaned_bytes_count')->default(0);
                $table->unsignedInteger('broken_links_count')->default(0);
                $table->unsignedInteger('duplicates_count')->default(0);
                $table->unsignedBigInteger('duplicates_bytes_count')->default(0);
                $table->decimal('duration_seconds', 8, 2)->default(0);
                $table->foreignId('initiated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('status', 20)->default('running');
                $table->text('error_message')->nullable();
                $table->json('scan_summary')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('storage_quarantined_files')) {
            Schema::create('storage_quarantined_files', function (Blueprint $table) {
                $table->id();
                $table->string('original_path', 1000);
                $table->string('quarantine_path', 1000);
                $table->string('file_name', 255);
                $table->unsignedBigInteger('file_size')->default(0);
                $table->char('file_hash_sha256', 64)->nullable();
                $table->foreignId('quarantined_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('expires_at')->index();
                $table->timestamp('restored_at')->nullable();
                $table->timestamp('purged_at')->nullable();
                $table->string('status', 30)->default('active');
                $table->timestamps();
            });
        } else {
            if ($driver === 'pgsql') {
                DB::statement('ALTER TABLE storage_quarantined_files DROP CONSTRAINT IF EXISTS storage_quarantined_files_orphaned_file_id_foreign');
            }
        }

        if (! Schema::hasTable('storage_retention_rules')) {
            Schema::create('storage_retention_rules', function (Blueprint $table) {
                $table->id();
                $table->string('key', 120)->unique();
                $table->text('value')->nullable();
                $table->string('description')->nullable();
                $table->boolean('is_active')->default(true);
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('media')) {
            Schema::create('media', function (Blueprint $table) {
                $table->id();
                $table->string('model_type');
                $table->string('model_id', 255);
                $table->uuid('uuid')->nullable()->unique();
                $table->string('collection_name');
                $table->string('name');
                $table->string('file_name');
                $table->string('mime_type')->nullable();
                $table->string('disk')->default('private');
                $table->string('conversions_disk')->nullable();
                $table->unsignedBigInteger('size');
                $table->json('manipulations');
                $table->json('custom_properties');
                $table->json('generated_conversions');
                $table->json('responsive_images');
                $table->unsignedInteger('order_column')->nullable()->index();
                $table->nullableTimestamps();
                $table->softDeletes();

                $table->index(['model_type', 'model_id'], 'media_model_type_model_id_index');
            });
        } else {
            if ($driver === 'pgsql') {
                DB::statement('ALTER TABLE media ALTER COLUMN model_id TYPE VARCHAR(255)');
                DB::statement("ALTER TABLE media ALTER COLUMN disk SET DEFAULT 'private'");
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('media');
        Schema::dropIfExists('storage_retention_rules');
        Schema::dropIfExists('storage_quarantined_files');
        Schema::dropIfExists('storage_scan_histories');
        Schema::dropIfExists('backups');
        Schema::dropIfExists('cloud_storage_uploads');
        Schema::dropIfExists('cloud_storage_connections');
        Schema::dropIfExists('db_slow_query_logs');
        Schema::dropIfExists('db_monitor_snapshots');
        Schema::dropIfExists('scheduled_task_logs');
    }
};
