<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('document_templates')) {
            Schema::create('document_templates', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 80)->unique();
                $table->string('name', 160);
                $table->string('letter_format_code', 80)->nullable();
                $table->longText('body_html');
                $table->json('variables')->nullable();
                $table->boolean('include_signature')->default(true);
                $table->boolean('is_active')->default(true)->index();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('generated_documents')) {
            Schema::create('generated_documents', function (Blueprint $table): void {
                $table->id();
                $table->string('uuid', 64)->unique();
                $table->foreignId('document_template_id')->nullable()->constrained('document_templates')->nullOnDelete();
                $table->string('document_number', 160)->index();
                $table->string('title', 180);
                $table->string('verification_hash', 64)->unique();
                $table->string('storage_disk', 40)->default('private');
                $table->string('storage_path', 500);
                $table->string('mime_type', 80)->default('text/html');
                $table->unsignedBigInteger('file_size_bytes')->default(0);
                $table->json('payload')->nullable();
                $table->foreignId('signer_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('generated_at')->useCurrent();
                $table->timestamps();
                $table->softDeletes();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('generated_documents');
        Schema::dropIfExists('document_templates');
    }
};
