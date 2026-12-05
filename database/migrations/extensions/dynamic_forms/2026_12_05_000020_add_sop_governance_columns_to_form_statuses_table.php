<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('form_statuses')) {
            return;
        }

        Schema::table('form_statuses', function (Blueprint $table): void {
            if (! Schema::hasColumn('form_statuses', 'sla_hours')) {
                $table->unsignedInteger('sla_hours')->nullable()->after('order');
            }

            if (! Schema::hasColumn('form_statuses', 'allowed_roles')) {
                $table->json('allowed_roles')->nullable()->after('sla_hours');
            }

            if (! Schema::hasColumn('form_statuses', 'requires_note')) {
                $table->boolean('requires_note')->default(false)->after('allowed_roles');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('form_statuses')) {
            return;
        }

        $dropCols = [];
        foreach (['requires_note', 'allowed_roles', 'sla_hours'] as $col) {
            if (Schema::hasColumn('form_statuses', $col)) {
                $dropCols[] = $col;
            }
        }

        if ($dropCols !== []) {
            Schema::table('form_statuses', function (Blueprint $table) use ($dropCols): void {
                $table->dropColumn($dropCols);
            });
        }
    }
};
