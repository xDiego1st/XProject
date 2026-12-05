<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('workflow_statuses')) {
            Schema::table('workflow_statuses', function (Blueprint $table): void {
                if (! Schema::hasColumn('workflow_statuses', 'allow_revision')) {
                    $table->boolean('allow_revision')->default(false)->after('sla_hours');
                }

                if (! Schema::hasColumn('workflow_statuses', 'notify_applicant')) {
                    $table->boolean('notify_applicant')->default(true)->after('allow_revision');
                }
            });
        }

        if (Schema::hasTable('workflow_transitions')) {
            Schema::table('workflow_transitions', function (Blueprint $table): void {
                if (! Schema::hasColumn('workflow_transitions', 'allow_requester')) {
                    $table->boolean('allow_requester')->default(false)->after('is_rejection');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('workflow_transitions') && Schema::hasColumn('workflow_transitions', 'allow_requester')) {
            Schema::table('workflow_transitions', function (Blueprint $table): void {
                $table->dropColumn('allow_requester');
            });
        }

        if (Schema::hasTable('workflow_statuses')) {
            $dropCols = [];
            foreach (['notify_applicant', 'allow_revision'] as $col) {
                if (Schema::hasColumn('workflow_statuses', $col)) {
                    $dropCols[] = $col;
                }
            }

            if ($dropCols !== []) {
                Schema::table('workflow_statuses', function (Blueprint $table) use ($dropCols): void {
                    $table->dropColumn($dropCols);
                });
            }
        }
    }
};
