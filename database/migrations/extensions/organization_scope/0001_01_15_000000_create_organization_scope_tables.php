<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('organization_units')) {
            Schema::create('organization_units', function (Blueprint $table) {
                $table->id();
                $table->foreignId('parent_id')->nullable()->constrained('organization_units')->nullOnDelete();
                $table->string('code', 80)->unique();
                $table->string('name', 150);
                $table->string('type', 60)->default('unit')->index();
                $table->boolean('is_active')->default(true);
                $table->json('metadata')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('iam_user_scopes')) {
            Schema::create('iam_user_scopes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('scope_type', 50)->index();
                $table->string('scope_value', 255)->index();
                $table->string('scope_label', 255)->nullable();
                $table->boolean('is_active')->default(true);
                $table->foreignId('granted_by')->nullable()->constrained('users')->nullOnDelete();
                $table->text('reason')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->unique(['user_id', 'scope_type', 'scope_value'], 'uq_iam_user_scope');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('iam_user_scopes');
        Schema::dropIfExists('organization_units');
    }
};
