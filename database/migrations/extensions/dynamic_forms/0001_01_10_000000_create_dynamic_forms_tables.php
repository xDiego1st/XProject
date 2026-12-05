<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('forms')) {
            Schema::create('forms', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('slug')->unique();
                $table->text('description')->nullable();
                $table->string('status', 30)->default('published')->index();
                $table->boolean('is_active')->default(true)->index();
                $table->unsignedBigInteger('current_published_version_id')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
            });
        } else {
            Schema::table('forms', function (Blueprint $table) {
                if (! Schema::hasColumn('forms', 'status')) {
                    $table->string('status', 30)->default('published')->after('description');
                }
                if (! Schema::hasColumn('forms', 'current_published_version_id')) {
                    $table->unsignedBigInteger('current_published_version_id')->nullable()->after('is_active');
                }
                if (! Schema::hasColumn('forms', 'created_by')) {
                    $table->foreignId('created_by')->nullable()->after('current_published_version_id')->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn('forms', 'updated_by')) {
                    $table->foreignId('updated_by')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn('forms', 'deleted_at')) {
                    $table->softDeletes();
                }
            });
        }

        if (! Schema::hasTable('form_sections')) {
            Schema::create('form_sections', function (Blueprint $table) {
                $table->id();
                $table->foreignId('form_id')->constrained('forms')->cascadeOnDelete();
                $table->string('title');
                $table->text('description')->nullable();
                $table->json('custom_conditions')->nullable();
                $table->integer('ordering')->default(0)->index();
                $table->boolean('is_repeatable')->default(false)->index();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('form_fields')) {
            Schema::create('form_fields', function (Blueprint $table) {
                $table->id();
                $table->foreignId('form_section_id')->nullable()->constrained('form_sections')->cascadeOnDelete();
                $table->foreignId('parent_field_id')->nullable()->constrained('form_fields')->cascadeOnDelete();
                $table->uuid('field_uuid')->nullable()->index();
                $table->string('field_key')->index();
                $table->string('field_type')->default('string');
                $table->string('input_name');
                $table->string('input_type');
                $table->text('input_desc')->nullable();
                $table->string('placeholder')->nullable();
                $table->string('rules')->nullable();
                $table->boolean('is_repeatable')->default(false)->index();
                $table->integer('min_rows')->nullable();
                $table->integer('max_rows')->nullable();
                $table->boolean('is_searchable')->default(false)->index();
                $table->boolean('is_sensitive')->default(false);
                $table->json('options')->nullable();
                $table->json('layout_config')->nullable();
                $table->json('custom_conditions')->nullable();
                $table->json('action_buttons')->nullable();
                $table->string('depends_on')->nullable();
                $table->integer('ordering')->default(0)->index();
                $table->timestamps();
            });
        } else {
            Schema::table('form_fields', function (Blueprint $table) {
                if (! Schema::hasColumn('form_fields', 'field_uuid')) {
                    $table->uuid('field_uuid')->nullable()->after('parent_field_id')->index();
                }
                if (! Schema::hasColumn('form_fields', 'is_sensitive')) {
                    $table->boolean('is_sensitive')->default(false)->after('is_searchable');
                }
            });
        }

        if (! Schema::hasTable('form_statuses')) {
            Schema::create('form_statuses', function (Blueprint $table) {
                $table->id();
                $table->foreignId('form_id')->constrained('forms')->cascadeOnDelete();
                $table->string('key')->index();
                $table->string('category')->default('processing');
                $table->string('label');
                $table->text('desc')->nullable();
                $table->string('color')->default('secondary');
                $table->string('icon')->nullable();
                $table->integer('order')->default(0);
                $table->timestamps();

                $table->unique(['form_id', 'key']);
            });
        }

        if (! Schema::hasTable('form_answers')) {
            Schema::create('form_answers', function (Blueprint $table) {
                $table->id();
                $table->foreignId('form_id')->constrained('forms')->cascadeOnDelete();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->json('answers')->nullable();
                $table->json('logs')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['form_id', 'created_at']);
            });
        }

        if (! Schema::hasTable('form_versions')) {
            Schema::create('form_versions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('form_id')->constrained('forms')->cascadeOnDelete();
                $table->unsignedInteger('version_number');
                $table->json('schema_snapshot');
                $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('published_at')->useCurrent();
                $table->timestamps();

                $table->unique(['form_id', 'version_number'], 'uq_form_version_number');
            });
        }

        if (! Schema::hasTable('form_submissions')) {
            Schema::create('form_submissions', function (Blueprint $table) {
                $table->id();
                $table->string('reference_number', 80)->unique();
                $table->foreignId('form_id')->constrained('forms')->cascadeOnDelete();
                $table->foreignId('form_version_id')->constrained('form_versions')->cascadeOnDelete();
                $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
                $table->boolean('is_draft')->default(false);
                $table->json('answers')->nullable();
                $table->timestamp('submitted_at')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['form_id', 'is_draft', 'created_at'], 'idx_form_submissions_lookup');
            });
        }

        if (! Schema::hasTable('form_submission_values')) {
            Schema::create('form_submission_values', function (Blueprint $table) {
                $table->id();
                $table->foreignId('submission_id')->constrained('form_submissions')->cascadeOnDelete();
                $table->foreignId('form_id')->constrained('forms')->cascadeOnDelete();
                $table->string('field_key', 120);
                $table->string('value_string', 500)->nullable();
                $table->decimal('value_number', 18, 4)->nullable();
                $table->date('value_date')->nullable();
                $table->boolean('value_boolean')->nullable();
                $table->timestamps();

                $table->index(['form_id', 'field_key', 'value_string'], 'idx_fsv_string');
                $table->index(['form_id', 'field_key', 'value_number'], 'idx_fsv_number');
                $table->index(['form_id', 'field_key', 'value_date'], 'idx_fsv_date');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('form_submission_values');
        Schema::dropIfExists('form_submissions');
        Schema::dropIfExists('form_versions');
        Schema::dropIfExists('form_answers');
        Schema::dropIfExists('form_statuses');
        Schema::dropIfExists('form_fields');
        Schema::dropIfExists('form_sections');
        Schema::dropIfExists('forms');
    }
};
