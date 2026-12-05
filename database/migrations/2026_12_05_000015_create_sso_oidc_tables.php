<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('sso_oidc_providers')) {
            Schema::create('sso_oidc_providers', function (Blueprint $table): void {
                $table->id();
                $table->string('slug', 60)->unique();
                $table->string('name', 120);
                $table->string('issuer_url', 500);
                $table->string('authorization_endpoint', 500)->nullable();
                $table->string('token_endpoint', 500)->nullable();
                $table->string('userinfo_endpoint', 500)->nullable();
                $table->string('client_id', 255);
                $table->text('client_secret');
                $table->string('scopes', 255)->default('openid profile email');
                $table->string('group_claim', 80)->default('groups');
                $table->json('role_mapping')->nullable();
                $table->boolean('auto_provision_users')->default(false);
                $table->boolean('is_active')->default(true)->index();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('sso_oidc_identities')) {
            Schema::create('sso_oidc_identities', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('provider_id')->constrained('sso_oidc_providers')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('subject', 255);
                $table->string('email', 255)->nullable();
                $table->timestamp('last_login_at')->nullable();
                $table->timestamps();

                $table->unique(['provider_id', 'subject'], 'uq_sso_oidc_provider_subject');
                $table->index('user_id', 'idx_sso_oidc_identities_user');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sso_oidc_identities');
        Schema::dropIfExists('sso_oidc_providers');
    }
};
