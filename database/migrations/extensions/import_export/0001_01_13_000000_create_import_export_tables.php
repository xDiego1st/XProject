<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('import_mapping_profiles')) {
            Schema::create('import_mapping_profiles', function (Blueprint $table) {
                $table->id();
                $table->string('name', 150);
                $table->string('adapter_key', 80)->index();
                $table->text('description')->nullable();
                $table->boolean('is_active')->default(true);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('import_mapping_profile_versions')) {
            Schema::create('import_mapping_profile_versions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('profile_id')->constrained('import_mapping_profiles')->cascadeOnDelete();
                $table->unsignedInteger('version_number');
                $table->json('mappings');
                $table->json('options')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['profile_id', 'version_number'], 'uq_imp_profile_ver');
            });
        }

        if (! Schema::hasTable('import_jobs')) {
            Schema::create('import_jobs', function (Blueprint $table) {
                $table->id();
                $table->uuid('job_uuid')->unique();
                $table->string('adapter_key', 80)->index();
                $table->foreignId('profile_id')->nullable()->constrained('import_mapping_profiles')->nullOnDelete();
                $table->string('status', 30)->default('draft')->index();
                $table->json('lookup_overrides')->nullable();
                $table->unsignedInteger('total_rows')->default(0);
                $table->unsignedInteger('valid_rows')->default(0);
                $table->unsignedInteger('error_rows')->default(0);
                $table->unsignedInteger('processed_rows')->default(0);
                $table->text('error_message')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('import_files')) {
            Schema::create('import_files', function (Blueprint $table) {
                $table->id();
                $table->foreignId('import_job_id')->constrained('import_jobs')->cascadeOnDelete();
                $table->string('disk', 50)->default('private');
                $table->string('file_path', 1000);
                $table->string('original_name', 255);
                $table->string('sheet_name', 150)->nullable();
                $table->unsignedInteger('header_row')->default(1);
                $table->json('detected_headers')->nullable();
                $table->unsignedInteger('row_count')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('import_mappings')) {
            Schema::create('import_mappings', function (Blueprint $table) {
                $table->id();
                $table->foreignId('import_job_id')->constrained('import_jobs')->cascadeOnDelete();
                $table->string('source_column', 150);
                $table->string('target_field', 150);
                $table->json('transform_rules')->nullable();
                $table->timestamps();

                $table->unique(['import_job_id', 'target_field'], 'uq_imp_job_target');
            });
        }

        if (! Schema::hasTable('import_staging_rows')) {
            Schema::create('import_staging_rows', function (Blueprint $table) {
                $table->id();
                $table->foreignId('import_job_id')->constrained('import_jobs')->cascadeOnDelete();
                $table->foreignId('import_file_id')->nullable()->constrained('import_files')->cascadeOnDelete();
                $table->unsignedInteger('row_number');
                $table->json('raw_data');
                $table->json('normalized_data')->nullable();
                $table->string('validation_status', 30)->default('pending'); // pending | valid | error | imported
                $table->boolean('has_lookup_issue')->default(false);
                $table->json('errors')->nullable();
                $table->timestamps();

                $table->index(['import_job_id', 'validation_status'], 'idx_imp_staging_status');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('import_staging_rows');
        Schema::dropIfExists('import_mappings');
        Schema::dropIfExists('import_files');
        Schema::dropIfExists('import_jobs');
        Schema::dropIfExists('import_mapping_profile_versions');
        Schema::dropIfExists('import_mapping_profiles');
    }
};
