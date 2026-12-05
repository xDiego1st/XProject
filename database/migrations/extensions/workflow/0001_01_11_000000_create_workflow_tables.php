<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('workflow_definitions')) {
            Schema::create('workflow_definitions', function (Blueprint $table) {
                $table->id();
                $table->string('key', 100)->unique();
                $table->string('name', 150);
                $table->text('description')->nullable();
                $table->string('subject_type', 150)->nullable()->index();
                $table->boolean('is_active')->default(true);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('workflow_statuses')) {
            Schema::create('workflow_statuses', function (Blueprint $table) {
                $table->id();
                $table->foreignId('workflow_definition_id')->constrained('workflow_definitions')->cascadeOnDelete();
                $table->string('key', 80);
                $table->string('label', 120);
                $table->string('category', 40)->default('in_progress'); // draft | in_progress | approved | rejected | completed
                $table->string('color', 30)->default('secondary');
                $table->string('icon', 60)->nullable();
                $table->boolean('is_initial')->default(false);
                $table->boolean('is_terminal')->default(false);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();

                $table->unique(['workflow_definition_id', 'key'], 'uq_wf_status_key');
            });
        }

        if (! Schema::hasTable('workflow_transitions')) {
            Schema::create('workflow_transitions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('workflow_definition_id')->constrained('workflow_definitions')->cascadeOnDelete();
                $table->string('name', 120);
                $table->foreignId('from_status_id')->constrained('workflow_statuses')->cascadeOnDelete();
                $table->foreignId('to_status_id')->constrained('workflow_statuses')->cascadeOnDelete();
                $table->string('required_permission', 150)->nullable();
                $table->json('allowed_roles')->nullable();
                $table->boolean('requires_note')->default(false);
                $table->boolean('is_rejection')->default(false);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();

                $table->index(['workflow_definition_id', 'from_status_id'], 'idx_wf_trans_from');
            });
        }

        if (! Schema::hasTable('workflow_states')) {
            Schema::create('workflow_states', function (Blueprint $table) {
                $table->id();
                $table->foreignId('workflow_definition_id')->constrained('workflow_definitions')->cascadeOnDelete();
                $table->string('subject_type', 150);
                $table->string('subject_id', 100);
                $table->foreignId('current_status_id')->constrained('workflow_statuses');
                $table->boolean('is_rejected')->default(false);
                $table->text('rejection_note')->nullable();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['subject_type', 'subject_id'], 'uq_wf_state_subject');
            });
        }

        if (! Schema::hasTable('workflow_histories')) {
            Schema::create('workflow_histories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('workflow_state_id')->constrained('workflow_states')->cascadeOnDelete();
                $table->foreignId('from_status_id')->nullable()->constrained('workflow_statuses')->nullOnDelete();
                $table->foreignId('to_status_id')->constrained('workflow_statuses');
                $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
                $table->text('note')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamp('transitioned_at')->useCurrent();

                $table->index(['workflow_state_id', 'transitioned_at'], 'idx_wf_history_state');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('workflow_histories');
        Schema::dropIfExists('workflow_states');
        Schema::dropIfExists('workflow_transitions');
        Schema::dropIfExists('workflow_statuses');
        Schema::dropIfExists('workflow_definitions');
    }
};
