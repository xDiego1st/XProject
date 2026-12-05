<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ai_assistant_logs')) {
            Schema::create('ai_assistant_logs', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('task_type', 60)->index(); // audit_query | log_summary | form_draft | docs_search
                $table->string('provider', 40)->default('local');
                $table->text('redacted_prompt');
                $table->unsignedInteger('redactions_applied')->default(0);
                $table->unsignedInteger('estimated_tokens')->default(0);
                $table->string('status', 30)->default('completed')->index();
                $table->json('metadata')->nullable();
                $table->timestamps();

                $table->index(['created_at', 'status'], 'idx_ai_logs_created_status');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_assistant_logs');
    }
};
