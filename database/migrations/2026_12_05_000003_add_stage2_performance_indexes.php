<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Additive performance & FK indexes across PostgreSQL, MySQL, and SQLite.
     *
     * @var array<string, array<string, array<int, string>>>
     */
    private const INDEXES = [
        'service_catalogs' => [
            'idx_service_catalogs_parent_id' => ['parent_id'],
            'idx_service_catalogs_form_id' => ['form_id'],
            'idx_service_catalogs_is_active' => ['is_active'],
            'idx_service_catalogs_deleted_at' => ['deleted_at'],
        ],
        'form_submission_values' => [
            'idx_fsv_submission_id' => ['submission_id'],
        ],
        'form_sections' => [
            'idx_form_sections_form_ordering' => ['form_id', 'ordering'],
        ],
        'form_fields' => [
            'idx_form_fields_section_ordering' => ['form_section_id', 'ordering'],
            'idx_form_fields_parent_ordering' => ['parent_field_id', 'ordering'],
        ],
        'form_submissions' => [
            'idx_form_submissions_version_id' => ['form_version_id'],
            'idx_form_submissions_submitted_by' => ['submitted_by'],
            'idx_form_submissions_submitted_at' => ['submitted_at'],
            'idx_form_submissions_deleted_at' => ['deleted_at'],
        ],
        'notification_user_reads' => [
            'idx_notif_user_reads_user_id' => ['user_id'],
        ],
        'import_files' => [
            'idx_import_files_job_id' => ['import_job_id'],
        ],
        'import_staging_rows' => [
            'idx_import_staging_job_id' => ['import_job_id'],
            'idx_import_staging_file_id' => ['import_file_id'],
            'idx_import_staging_job_lookup' => ['import_job_id', 'has_lookup_issue'],
            'idx_import_staging_job_row' => ['import_job_id', 'row_number'],
        ],
        'scheduled_task_logs' => [
            'idx_scheduled_task_logs_created_at' => ['created_at'],
        ],
        'short_urls' => [
            'idx_short_urls_expires_at' => ['expires_at'],
        ],
        'organization_units' => [
            'idx_organization_units_parent_id' => ['parent_id'],
        ],
        'backups' => [
            'idx_backups_cloud_connection_id' => ['cloud_connection_id'],
        ],
        'db_monitor_snapshots' => [
            'idx_db_snapshots_conn_captured' => ['connection_name', 'captured_at'],
        ],
        'storage_quarantined_files' => [
            'idx_storage_quarantine_status_expires' => ['status', 'expires_at'],
        ],
        'notification_deliveries' => [
            'idx_notif_deliveries_template_key' => ['template_key'],
        ],
        'notification_campaigns' => [
            'idx_notif_campaigns_template_key' => ['template_key'],
        ],
        'password_reset_otps' => [
            'idx_password_reset_otps_consumed_at' => ['consumed_at'],
        ],
    ];

    public function up(): void
    {
        foreach (self::INDEXES as $table => $indexes) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            foreach ($indexes as $indexName => $columns) {
                $allColumnsExist = true;
                foreach ($columns as $col) {
                    if (! Schema::hasColumn($table, $col)) {
                        $allColumnsExist = false;
                        break;
                    }
                }

                if (! $allColumnsExist || Schema::hasIndex($table, $indexName)) {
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
