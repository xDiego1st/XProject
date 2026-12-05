<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('webhook_endpoints')) {
            Schema::create('webhook_endpoints', function (Blueprint $table): void {
                $table->id();
                $table->string('name', 150);
                $table->string('url', 500);
                $table->text('secret');
                $table->json('events');
                $table->boolean('is_active')->default(true)->index();
                $table->unsignedSmallInteger('timeout_seconds')->default(10);
                $table->unsignedTinyInteger('max_retries')->default(5);
                $table->unsignedSmallInteger('consecutive_failures')->default(0);
                $table->unsignedSmallInteger('circuit_breaker_threshold')->default(10);
                $table->timestamp('disabled_at')->nullable();
                $table->string('disabled_reason', 255)->nullable();
                $table->timestamp('last_delivered_at')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('webhook_deliveries')) {
            Schema::create('webhook_deliveries', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('webhook_endpoint_id')->constrained('webhook_endpoints')->cascadeOnDelete();
                $table->string('delivery_uuid', 64)->unique();
                $table->string('event', 120)->index();
                $table->json('payload');
                $table->string('status', 30)->default('pending')->index();
                $table->unsignedTinyInteger('attempts')->default(0);
                $table->unsignedSmallInteger('response_status')->nullable();
                $table->text('response_body')->nullable();
                $table->text('error_message')->nullable();
                $table->unsignedInteger('duration_ms')->nullable();
                $table->timestamp('delivered_at')->nullable();
                $table->timestamp('next_retry_at')->nullable();
                $table->timestamps();

                $table->index(['webhook_endpoint_id', 'created_at'], 'idx_webhook_deliveries_ep_created');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_deliveries');
        Schema::dropIfExists('webhook_endpoints');
    }
};
