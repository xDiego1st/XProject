<?php

declare(strict_types=1);

namespace Tests\Feature\Database;

use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SopMigrationsAndHotPathIndexesTest extends TestCase
{
    use RefreshDatabase;

    public function test_sop_and_hot_path_migrations_rollback_safely_and_remigrate_idempotently_on_sqlite_memory(): void
    {
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));

        $migrationPaths = [
            database_path('migrations/extensions/dynamic_forms/2026_12_05_000020_add_sop_governance_columns_to_form_statuses_table.php'),
            database_path('migrations/extensions/dynamic_forms/2026_12_05_000021_add_transition_rules_and_automations_to_form_statuses_table.php'),
            database_path('migrations/extensions/workflow/2026_12_05_000012_add_sop_flags_to_workflow_tables.php'),
            database_path('migrations/2026_12_05_000022_add_hot_path_composite_indexes.php'),
        ];

        $migrations = [];
        foreach ($migrationPaths as $path) {
            $this->assertFileExists($path);
            $migration = require $path;
            $this->assertInstanceOf(Migration::class, $migration);
            $migrations[$path] = $migration;
        }

        // Verify initial migrated state
        $this->assertTrue(Schema::hasColumns('form_statuses', [
            'sla_hours',
            'allowed_roles',
            'requires_note',
            'allowed_from_keys',
            'allow_requester',
            'allow_revision',
            'notify_applicant',
        ]));
        $this->assertTrue(Schema::hasColumns('workflow_statuses', ['allow_revision', 'notify_applicant']));
        $this->assertTrue(Schema::hasColumn('workflow_transitions', 'allow_requester'));

        $expectedIndexes = [
            'form_statuses' => ['idx_form_statuses_form_order'],
            'workflow_statuses' => ['idx_wf_statuses_def_sort'],
            'workflow_transitions' => ['idx_wf_trans_def_from_sort', 'idx_wf_trans_from_sort', 'idx_wf_trans_to_sort'],
            'workflow_states' => ['idx_wf_states_current_status', 'idx_wf_states_def_status'],
            'workflow_histories' => ['idx_wf_hist_from_status', 'idx_wf_hist_to_status'],
            'form_submissions' => ['idx_form_submissions_form_del_created'],
            'system_audit_logs' => ['idx_sys_audit_occurred_id'],
            'notifications' => ['idx_notifications_created_at'],
            'scheduled_task_logs' => ['idx_stl_status_created_at'],
        ];

        foreach ($expectedIndexes as $table => $indexNames) {
            foreach ($indexNames as $indexName) {
                $this->assertTrue(
                    Schema::hasIndex($table, $indexName),
                    "Expected hot-path index [{$indexName}] on [{$table}] to exist after migration."
                );
            }
        }

        // Rollback in reverse dependency order twice (testing idempotent down())
        foreach (array_reverse($migrations) as $migration) {
            $migration->down();
            $migration->down();
        }

        foreach ($expectedIndexes as $table => $indexNames) {
            foreach ($indexNames as $indexName) {
                $this->assertFalse(
                    Schema::hasIndex($table, $indexName),
                    "Expected index [{$indexName}] on [{$table}] to be dropped after rollback."
                );
            }
        }

        foreach (['sla_hours', 'allowed_roles', 'requires_note', 'allowed_from_keys', 'allow_requester', 'allow_revision', 'notify_applicant'] as $col) {
            $this->assertFalse(Schema::hasColumn('form_statuses', $col));
        }
        $this->assertFalse(Schema::hasColumn('workflow_statuses', 'allow_revision'));
        $this->assertFalse(Schema::hasColumn('workflow_statuses', 'notify_applicant'));
        $this->assertFalse(Schema::hasColumn('workflow_transitions', 'allow_requester'));

        // Re-migrate forward twice (testing idempotent up())
        foreach ($migrations as $migration) {
            $migration->up();
            $migration->up();
        }

        $this->assertTrue(Schema::hasColumns('form_statuses', [
            'sla_hours',
            'allowed_roles',
            'requires_note',
            'allowed_from_keys',
            'allow_requester',
            'allow_revision',
            'notify_applicant',
        ]));
        $this->assertTrue(Schema::hasColumns('workflow_statuses', ['allow_revision', 'notify_applicant']));
        $this->assertTrue(Schema::hasColumn('workflow_transitions', 'allow_requester'));

        foreach ($expectedIndexes as $table => $indexNames) {
            foreach ($indexNames as $indexName) {
                $this->assertTrue(
                    Schema::hasIndex($table, $indexName),
                    "Expected hot-path index [{$indexName}] on [{$table}] to exist after idempotent re-migration."
                );
            }
        }
    }
}
