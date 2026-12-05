<?php

declare(strict_types=1);

namespace Tests\Feature\Database;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class FreshMigrationBootTest extends TestCase
{
    public function test_fresh_migration_and_neutral_seeders_boot_cleanly_without_legacy_tables(): void
    {
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));

        $this->artisan('migrate:fresh', ['--seed' => true, '--force' => true])
            ->assertExitCode(0);

        $tables = collect(DB::select("SELECT name FROM sqlite_master WHERE type = 'table'"))
            ->pluck('name')
            ->all();

        // Zero legacy public / FAQ / LLTT / superseded tables
        foreach ($tables as $table) {
            $this->assertStringStartsNotWith('public_', $table, "Legacy table [{$table}] must not exist in fresh baseline.");
            $this->assertStringStartsNotWith('lltt_', $table, "Legacy table [{$table}] must not exist in fresh baseline.");
        }

        $forbiddenTables = [
            'faqs',
            'wa_notification_templates',
            'wa_notification_settings',
            'storage_policies',
            'user_role_permission_overrides',
            'cloud_storage_providers',
            'cloud_storage_accounts',
        ];

        foreach ($forbiddenTables as $forbidden) {
            $this->assertFalse(Schema::hasTable($forbidden), "Superseded table [{$forbidden}] must not exist.");
        }

        // Core v2.0 tables must exist
        $expectedTables = [
            'users',
            'roles',
            'permissions',
            'iam_user_overrides',
            'web_settings',
            'system_audit_logs',
            'cloud_storage_connections',
            'cloud_storage_uploads',
            'storage_retention_rules',
            'notification_templates',
            'notifications',
            'forms',
            'service_catalogs',
            'letter_formats',
            'short_urls',
        ];

        foreach ($expectedTables as $expected) {
            $this->assertTrue(Schema::hasTable($expected), "Expected table [{$expected}] is missing.");
        }

        // Neutral role scale (0-100) without legacy ADMINISTRATOR role
        $this->assertNull(Role::where('name', 'ADMINISTRATOR')->first());
        $this->assertSame(100, (int) Role::where('name', 'SUPER-ADMIN')->value('level'));
        $this->assertSame(80, (int) Role::where('name', 'ADMIN')->value('level'));
        $this->assertSame(50, (int) Role::where('name', 'MANAGER')->value('level'));
        $this->assertSame(10, (int) Role::where('name', 'USER')->value('level'));

        // Seeders remain idempotent when re-run
        $this->seed(DatabaseSeeder::class);
    }

    public function test_all_platform_extensions_are_enabled_by_default(): void
    {
        $extensions = config('platform.extensions', []);

        $expectedEnabledKeys = [
            'dynamic_forms',
            'service_catalog',
            'import_export',
            'campaigns',
            'organization_scope',
            'document_numbering',
            'digital_signature',
            'api_access_keys',
            'visitor_analytics',
            'short_urls',
            'workflow',
            'webhooks',
            'document_generation',
            'reporting',
        ];
        $expectedOptInKeys = [
            'sso_oidc',
            'ai_assistant',
        ];

        $this->assertCount(16, $extensions);

        foreach ($expectedEnabledKeys as $key) {
            $this->assertArrayHasKey($key, $extensions, "Extension [{$key}] missing from config('platform.extensions').");
            $this->assertTrue((bool) ($extensions[$key]['enabled'] ?? false), "Extension [{$key}] must be enabled by default.");
        }

        foreach ($expectedOptInKeys as $key) {
            $this->assertArrayHasKey($key, $extensions, "Opt-in extension [{$key}] missing from config('platform.extensions').");
            $this->assertFalse((bool) ($extensions[$key]['enabled'] ?? true), "Opt-in extension [{$key}] must be disabled by default.");
        }
    }
}
