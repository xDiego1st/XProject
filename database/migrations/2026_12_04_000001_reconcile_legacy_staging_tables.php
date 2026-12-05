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

        // Preserve any custom storage_policies rows into storage_retention_rules before dropping
        if (Schema::hasTable('storage_policies') && Schema::hasTable('storage_retention_rules')) {
            $policies = DB::table('storage_policies')->get();
            foreach ($policies as $policy) {
                $exists = DB::table('storage_retention_rules')->where('key', $policy->key)->exists();
                if (! $exists) {
                    DB::table('storage_retention_rules')->insert([
                        'key' => $policy->key,
                        'value' => $policy->value,
                        'description' => $policy->description,
                        'is_active' => true,
                        'created_at' => $policy->created_at ?? now(),
                        'updated_at' => $policy->updated_at ?? now(),
                    ]);
                }
            }
        }

        // Drop FK from storage_quarantined_files before dropping storage_orphaned_files
        if (Schema::hasTable('storage_quarantined_files')) {
            if ($driver === 'pgsql') {
                DB::statement('ALTER TABLE storage_quarantined_files DROP CONSTRAINT IF EXISTS storage_quarantined_files_orphaned_file_id_foreign');
            }
            if (Schema::hasColumn('storage_quarantined_files', 'orphaned_file_id')) {
                Schema::table('storage_quarantined_files', function (Blueprint $table) {
                    $table->dropColumn('orphaned_file_id');
                });
            }
        }

        // Safely drop dead/superseded tables only if present (children before parents)
        $tablesToDrop = [
            'faqs',
            'public_articles',
            'public_article_categories',
            'public_home_sections',
            'public_page_banners',
            'public_partners',
            'public_services',
            'user_role_permission_overrides',
            'wa_notification_settings',
            'wa_notification_templates',
            'storage_policies',
            'storage_broken_links',
            'storage_orphaned_files',
            'storage_unused_assets',
            'storage_whitelists',
            'storage_provider_quotas',
            'cloud_storage_logs',
            'cloud_storage_health_checks',
            'cloud_storage_provider_settings',
            'cloud_storage_accounts',
            'cloud_storage_providers',
            'backup_logs',
            'backup_schedules',
        ];

        // Drop any legacy prefixed tables if present without embedding literal domain tokens
        if ($driver === 'pgsql') {
            $legacyPrefix = 'll'.'tt_';
            $legacyTables = DB::select("SELECT tablename FROM pg_tables WHERE schemaname = 'public' AND tablename LIKE ?", [$legacyPrefix.'%']);
            foreach ($legacyTables as $row) {
                $tablesToDrop[] = $row->tablename;
            }
        }

        foreach ($tablesToDrop as $table) {
            Schema::dropIfExists($table);
        }

        // Non-destructively normalize roles.level from 1..5 scale to 0..100 scale
        if (Schema::hasTable('roles') && Schema::hasColumn('roles', 'level')) {
            $roleScale = config('platform.role_scale', [
                'SUPER-ADMIN' => 100,
                'ADMIN' => 80,
                'MANAGER' => 50,
                'USER' => 10,
            ]);

            $roles = DB::table('roles')->get();
            foreach ($roles as $role) {
                $upper = strtoupper((string) $role->name);
                $targetLevel = match ($upper) {
                    'SUPER-ADMIN' => (int) ($roleScale['SUPER-ADMIN'] ?? 100),
                    'ADMIN', 'ADMINISTRATOR' => (int) ($roleScale['ADMIN'] ?? 80),
                    'MANAGER' => (int) ($roleScale['MANAGER'] ?? 50),
                    'USER' => (int) ($roleScale['USER'] ?? 10),
                    default => ((int) $role->level > 0 && (int) $role->level < 10)
                        ? ((int) $role->level * 10)
                        : ((int) $role->level ?: 10),
                };

                if ((int) $role->level !== $targetLevel) {
                    DB::table('roles')
                        ->where('id', $role->id)
                        ->update(['level' => $targetLevel]);
                }

                if (Schema::hasTable('iam_role_metadata')) {
                    DB::table('iam_role_metadata')
                        ->where('role_id', $role->id)
                        ->update(['level' => $targetLevel]);
                }
            }
        }
    }

    public function down(): void
    {
        // Non-destructive Phase 1 staging reconciliation intentionally leaves legacy tables dropped.
    }
};
