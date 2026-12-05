<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('notification_campaigns')) {
            Schema::create('notification_campaigns', function (Blueprint $table) {
                $table->id();
                $table->string('title', 200);
                $table->string('template_key', 120)->nullable();
                $table->json('channels');
                $table->json('audience_criteria')->nullable();
                $table->text('custom_title')->nullable();
                $table->text('custom_body')->nullable();
                $table->string('action_url', 500)->nullable();
                $table->string('status', 30)->default('draft')->index(); // draft | scheduled | running | completed | cancelled | failed
                $table->timestamp('scheduled_at')->nullable()->index();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->unsignedInteger('total_recipients')->default(0);
                $table->unsignedInteger('sent_count')->default(0);
                $table->unsignedInteger('failed_count')->default(0);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('notification_campaign_recipients')) {
            Schema::create('notification_campaign_recipients', function (Blueprint $table) {
                $table->id();
                $table->foreignId('campaign_id')->constrained('notification_campaigns')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('recipient_identifier', 150)->nullable();
                $table->string('status', 30)->default('pending'); // pending | sent | failed | skipped
                $table->text('error_message')->nullable();
                $table->timestamp('processed_at')->nullable();
                $table->timestamps();

                $table->index(['campaign_id', 'status'], 'idx_campaign_recipients_status');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_campaign_recipients');
        Schema::dropIfExists('notification_campaigns');
    }
};
