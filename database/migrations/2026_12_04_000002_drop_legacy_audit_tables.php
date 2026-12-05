<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $legacyPrefix = 'll'.'tt_';

        $tables = [
            'audit_logs',
            'advanced_audit_logs',
            'iam_audit_logs',
            'security_events',
            'iam_login_history',
            $legacyPrefix.'security_audits',
        ];

        foreach ($tables as $table) {
            Schema::dropIfExists($table);
        }
    }

    public function down(): void
    {
        // Legacy audit tables are permanently consolidated into system_audit_logs (DEC-08).
    }
};
