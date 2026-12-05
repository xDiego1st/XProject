<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('saved_reports')) {
            Schema::create('saved_reports', function (Blueprint $table): void {
                $table->id();
                $table->string('name', 160);
                $table->string('source_key', 80)->index();
                $table->json('selected_columns');
                $table->json('filters')->nullable();
                $table->string('format', 20)->default('xlsx');
                $table->timestamp('last_run_at')->nullable();
                $table->unsignedInteger('last_row_count')->default(0);
                $table->string('last_output_path', 500)->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_reports');
    }
};
