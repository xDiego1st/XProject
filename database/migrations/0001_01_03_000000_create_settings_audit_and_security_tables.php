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

        if (! Schema::hasTable('web_settings')) {
            Schema::create('web_settings', function (Blueprint $table) {
                $table->id();
                $table->string('key', 120)->unique();
                $table->string('group', 50)->default('system')->index();
                $table->text('value')->nullable();
                $table->string('value_type', 20)->default('string');
                $table->boolean('is_public_safe')->default(false);
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        } else {
            if ($driver === 'pgsql') {
                DB::statement('ALTER TABLE web_settings DROP CONSTRAINT IF EXISTS web_settings_type_check');
                if (Schema::hasColumn('web_settings', 'name')) {
                    DB::statement('ALTER TABLE web_settings ALTER COLUMN name DROP NOT NULL');
                }
            }

            Schema::table('web_settings', function (Blueprint $table) {
                if (! Schema::hasColumn('web_settings', 'key')) {
                    $table->string('key', 120)->nullable()->after('id');
                }
                if (! Schema::hasColumn('web_settings', 'group')) {
                    $table->string('group', 50)->default('system')->after('key');
                }
                if (! Schema::hasColumn('web_settings', 'value')) {
                    $table->text('value')->nullable()->after('group');
                }
                if (! Schema::hasColumn('web_settings', 'value_type')) {
                    $table->string('value_type', 20)->default('string')->after('value');
                }
                if (! Schema::hasColumn('web_settings', 'is_public_safe')) {
                    $table->boolean('is_public_safe')->default(false)->after('value_type');
                }
                if (! Schema::hasColumn('web_settings', 'updated_by')) {
                    $table->foreignId('updated_by')->nullable()->after('is_public_safe')->constrained('users')->nullOnDelete();
                }
            });

            if (Schema::hasColumn('web_settings', 'name') && Schema::hasColumn('web_settings', 'key')) {
                DB::table('web_settings')
                    ->whereNull('key')
                    ->update([
                        'key' => DB::raw('name'),
                        'group' => DB::raw("COALESCE(\"group\", 'system')"),
                        'value' => DB::raw('data'),
                        'value_type' => DB::raw("COALESCE(value_type, 'string')"),
                    ]);
            }

            if ($driver === 'pgsql') {
                DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS web_settings_key_unique ON web_settings ("key")');
                DB::statement('CREATE INDEX IF NOT EXISTS web_settings_group_index ON web_settings ("group")');
            }
        }

        if (! Schema::hasTable('system_audit_logs')) {
            if ($driver === 'pgsql') {
                DB::statement(<<<'SQL'
                    CREATE TABLE system_audit_logs (
                        id BIGSERIAL,
                        correlation_id UUID NULL,
                        session_id VARCHAR(255) NULL,
                        stream VARCHAR(40) NOT NULL DEFAULT 'SYSTEM',
                        module VARCHAR(80) NOT NULL DEFAULT 'core',
                        action VARCHAR(120) NOT NULL,
                        status VARCHAR(30) NOT NULL DEFAULT 'success',
                        severity VARCHAR(20) NOT NULL DEFAULT 'info',
                        actor_id BIGINT NULL,
                        actor_type VARCHAR(150) NULL,
                        actor_name VARCHAR(150) NULL,
                        actor_role VARCHAR(80) NULL,
                        actor_scope_type VARCHAR(80) NULL,
                        actor_scope_id VARCHAR(100) NULL,
                        subject_type VARCHAR(150) NULL,
                        subject_id VARCHAR(100) NULL,
                        subject_label VARCHAR(255) NULL,
                        old_values JSONB NULL,
                        new_values JSONB NULL,
                        metadata JSONB NULL,
                        ip_address VARCHAR(45) NULL,
                        http_method VARCHAR(10) NULL,
                        request_path TEXT NULL,
                        user_agent TEXT NULL,
                        duration_ms INTEGER NULL,
                        partition_key CHAR(7) NULL,
                        chain_seq BIGINT NULL,
                        prev_hmac CHAR(64) NULL,
                        row_hmac CHAR(64) NULL,
                        occurred_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL DEFAULT CURRENT_TIMESTAMP,
                        PRIMARY KEY (id, occurred_at)
                    ) PARTITION BY RANGE (occurred_at)
                SQL);

                $monthStart = now()->startOfMonth()->format('Y-m-d 00:00:00');
                $nextMonthStart = now()->startOfMonth()->addMonth()->format('Y-m-d 00:00:00');
                $monthSuffix = now()->format('Y_m');

                DB::statement("CREATE TABLE IF NOT EXISTS system_audit_logs_{$monthSuffix} PARTITION OF system_audit_logs FOR VALUES FROM ('{$monthStart}') TO ('{$nextMonthStart}')");
                DB::statement('CREATE TABLE IF NOT EXISTS system_audit_logs_default PARTITION OF system_audit_logs DEFAULT');

                DB::statement('CREATE INDEX IF NOT EXISTS idx_sys_audit_stream_occurred ON system_audit_logs (stream, occurred_at)');
                DB::statement('CREATE INDEX IF NOT EXISTS idx_sys_audit_actor_occurred ON system_audit_logs (actor_id, occurred_at)');
                DB::statement('CREATE INDEX IF NOT EXISTS idx_sys_audit_subject_occurred ON system_audit_logs (subject_type, subject_id, occurred_at)');
                DB::statement('CREATE INDEX IF NOT EXISTS idx_sys_audit_correlation ON system_audit_logs (correlation_id)');
                DB::statement('CREATE INDEX IF NOT EXISTS idx_sys_audit_severity_occurred ON system_audit_logs (severity, occurred_at)');
                DB::statement('CREATE INDEX IF NOT EXISTS idx_sys_audit_partition_chain ON system_audit_logs (partition_key, chain_seq)');
                DB::statement('CREATE INDEX IF NOT EXISTS idx_sys_audit_old_gin ON system_audit_logs USING GIN (old_values)');
                DB::statement('CREATE INDEX IF NOT EXISTS idx_sys_audit_new_gin ON system_audit_logs USING GIN (new_values)');
                DB::statement('CREATE INDEX IF NOT EXISTS idx_sys_audit_meta_gin ON system_audit_logs USING GIN (metadata)');
            } else {
                Schema::create('system_audit_logs', function (Blueprint $table) {
                    $table->id();
                    $table->uuid('correlation_id')->nullable()->index();
                    $table->string('session_id', 255)->nullable();
                    $table->string('stream', 40)->default('SYSTEM');
                    $table->string('module', 80)->default('core');
                    $table->string('action', 120);
                    $table->string('status', 30)->default('success');
                    $table->string('severity', 20)->default('info');
                    $table->unsignedBigInteger('actor_id')->nullable();
                    $table->string('actor_type', 150)->nullable();
                    $table->string('actor_name', 150)->nullable();
                    $table->string('actor_role', 80)->nullable();
                    $table->string('actor_scope_type', 80)->nullable();
                    $table->string('actor_scope_id', 100)->nullable();
                    $table->string('subject_type', 150)->nullable();
                    $table->string('subject_id', 100)->nullable();
                    $table->string('subject_label', 255)->nullable();
                    $table->json('old_values')->nullable();
                    $table->json('new_values')->nullable();
                    $table->json('metadata')->nullable();
                    $table->string('ip_address', 45)->nullable();
                    $table->string('http_method', 10)->nullable();
                    $table->text('request_path')->nullable();
                    $table->text('user_agent')->nullable();
                    $table->unsignedInteger('duration_ms')->nullable();
                    $table->char('partition_key', 7)->nullable();
                    $table->unsignedBigInteger('chain_seq')->nullable();
                    $table->char('prev_hmac', 64)->nullable();
                    $table->char('row_hmac', 64)->nullable();
                    $table->timestamp('occurred_at')->useCurrent();

                    $table->index(['stream', 'occurred_at'], 'idx_sys_audit_stream_occurred');
                    $table->index(['actor_id', 'occurred_at'], 'idx_sys_audit_actor_occurred');
                    $table->index(['subject_type', 'subject_id', 'occurred_at'], 'idx_sys_audit_subject_occurred');
                    $table->index(['severity', 'occurred_at'], 'idx_sys_audit_severity_occurred');
                    $table->index(['partition_key', 'chain_seq'], 'idx_sys_audit_partition_chain');
                });
            }
        }

        if (! Schema::hasTable('ip_blacklists')) {
            Schema::create('ip_blacklists', function (Blueprint $table) {
                $table->id();
                $table->string('ip_address', 45)->unique();
                $table->text('reason')->nullable();
                $table->string('source', 30)->default('manual');
                $table->unsignedInteger('strikes')->default(1);
                $table->boolean('is_permanent')->default(false);
                $table->timestamp('expires_at')->nullable();
                $table->json('metadata')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['is_permanent', 'expires_at'], 'ip_blacklists_is_permanent_expires_at_index');
            });
        } else {
            Schema::table('ip_blacklists', function (Blueprint $table) {
                if (! Schema::hasColumn('ip_blacklists', 'source')) {
                    $table->string('source', 30)->default('manual')->after('reason');
                }
                if (! Schema::hasColumn('ip_blacklists', 'strikes')) {
                    $table->unsignedInteger('strikes')->default(1)->after('source');
                }
                if (! Schema::hasColumn('ip_blacklists', 'expires_at')) {
                    $table->timestamp('expires_at')->nullable()->after('is_permanent');
                }
                if (! Schema::hasColumn('ip_blacklists', 'metadata')) {
                    $table->json('metadata')->nullable()->after('expires_at');
                }
            });

            if (Schema::hasColumn('ip_blacklists', 'strike_count') && Schema::hasColumn('ip_blacklists', 'strikes')) {
                DB::table('ip_blacklists')->update([
                    'strikes' => DB::raw('COALESCE(strike_count, strikes, 1)'),
                ]);
            }
            if (Schema::hasColumn('ip_blacklists', 'blocked_until') && Schema::hasColumn('ip_blacklists', 'expires_at')) {
                DB::table('ip_blacklists')
                    ->whereNull('expires_at')
                    ->whereNotNull('blocked_until')
                    ->update(['expires_at' => DB::raw('blocked_until')]);
            }

            if ($driver === 'pgsql') {
                DB::statement('CREATE INDEX IF NOT EXISTS ip_blacklists_is_permanent_expires_at_index ON ip_blacklists (is_permanent, expires_at)');
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ip_blacklists');
        Schema::dropIfExists('system_audit_logs');
        Schema::dropIfExists('web_settings');
    }
};
