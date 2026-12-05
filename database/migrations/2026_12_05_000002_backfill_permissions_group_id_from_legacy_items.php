<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Safely backfill canonical permissions.group_id from legacy iam_permission_group_items
     * on pre-consolidation databases (additive & non-destructive).
     */
    public function up(): void
    {
        if (
            ! Schema::hasTable('iam_permission_group_items')
            || ! Schema::hasTable('permissions')
            || ! Schema::hasColumn('permissions', 'group_id')
        ) {
            return;
        }

        $items = DB::table('iam_permission_group_items')
            ->select(['permission_id', 'group_id'])
            ->get();

        foreach ($items as $item) {
            DB::table('permissions')
                ->where('id', $item->permission_id)
                ->whereNull('group_id')
                ->update(['group_id' => $item->group_id]);
        }
    }

    public function down(): void
    {
        // Non-destructive backfill: no rollback needed.
    }
};
