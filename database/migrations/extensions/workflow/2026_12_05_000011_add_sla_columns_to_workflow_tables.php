<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('workflow_statuses') && ! Schema::hasColumn('workflow_statuses', 'sla_hours')) {
            Schema::table('workflow_statuses', function (Blueprint $table): void {
                $table->unsignedInteger('sla_hours')->nullable()->after('is_terminal');
            });
        }

        if (Schema::hasTable('workflow_states') && ! Schema::hasColumn('workflow_states', 'sla_due_at')) {
            Schema::table('workflow_states', function (Blueprint $table): void {
                $table->timestamp('sla_due_at')->nullable()->after('rejection_note')->index('idx_wf_state_sla_due');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('workflow_states') && Schema::hasColumn('workflow_states', 'sla_due_at')) {
            Schema::table('workflow_states', function (Blueprint $table): void {
                $table->dropIndex('idx_wf_state_sla_due');
                $table->dropColumn('sla_due_at');
            });
        }

        if (Schema::hasTable('workflow_statuses') && Schema::hasColumn('workflow_statuses', 'sla_hours')) {
            Schema::table('workflow_statuses', function (Blueprint $table): void {
                $table->dropColumn('sla_hours');
            });
        }
    }
};
