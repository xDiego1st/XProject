<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Hot-path composite & FK indexes verified via SQLite EXPLAIN QUERY PLAN
     * across PostgreSQL, MySQL, and SQLite (all identifiers <= 37 chars).
     *
     * @var array<string, array<string, array<int, string>>>
     */
    private const INDEXES = [
        'form_statuses' => [
            'idx_form_statuses_form_order' => ['form_id', 'order'],
        ],
        'workflow_statuses' => [
            'idx_wf_statuses_def_sort' => ['workflow_definition_id', 'sort_order'],
        ],
        'workflow_transitions' => [
            'idx_wf_trans_def_from_sort' => ['workflow_definition_id', 'from_status_id', 'sort_order'],
            'idx_wf_trans_from_sort' => ['from_status_id', 'sort_order'],
            'idx_wf_trans_to_sort' => ['to_status_id', 'sort_order'],
        ],
        'workflow_states' => [
            'idx_wf_states_current_status' => ['current_status_id'],
            'idx_wf_states_def_status' => ['workflow_definition_id', 'current_status_id'],
        ],
        'workflow_histories' => [
            'idx_wf_hist_from_status' => ['from_status_id'],
            'idx_wf_hist_to_status' => ['to_status_id'],
        ],
        'form_submissions' => [
            'idx_form_submissions_form_del_created' => ['form_id', 'deleted_at', 'created_at'],
        ],
        'system_audit_logs' => [
            'idx_sys_audit_occurred_id' => ['occurred_at', 'id'],
        ],
        'notifications' => [
            'idx_notifications_created_at' => ['created_at'],
        ],
        'scheduled_task_logs' => [
            'idx_stl_status_created_at' => ['status', 'created_at'],
        ],
    ];

    public function up(): void
    {
        foreach (self::INDEXES as $table => $indexes) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            foreach ($indexes as $indexName => $columns) {
                if (! Schema::hasColumns($table, $columns) || Schema::hasIndex($table, $indexName)) {
                    continue;
                }

                Schema::table($table, static function (Blueprint $blueprint) use ($columns, $indexName): void {
                    $blueprint->index($columns, $indexName);
                });
            }
        }
    }

    public function down(): void
    {
        foreach (self::INDEXES as $table => $indexes) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            foreach (array_keys($indexes) as $indexName) {
                if (! Schema::hasIndex($table, $indexName)) {
                    continue;
                }

                Schema::table($table, static function (Blueprint $blueprint) use ($indexName): void {
                    $blueprint->dropIndex($indexName);
                });
            }
        }
    }
};
