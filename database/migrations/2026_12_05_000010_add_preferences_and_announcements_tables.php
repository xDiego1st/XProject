<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'preferences')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->json('preferences')->nullable()->after('keterangan_alamat');
            });
        }

        if (! Schema::hasTable('system_announcements')) {
            Schema::create('system_announcements', function (Blueprint $table): void {
                $table->id();
                $table->string('title', 180);
                $table->text('body');
                $table->string('severity', 20)->default('info')->index();
                $table->json('target_roles')->nullable();
                $table->timestamp('starts_at')->nullable()->index();
                $table->timestamp('ends_at')->nullable()->index();
                $table->boolean('is_dismissible')->default(true);
                $table->boolean('is_active')->default(true)->index();
                $table->string('action_label', 80)->nullable();
                $table->string('action_url', 500)->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['is_active', 'starts_at', 'ends_at'], 'idx_announcements_active_window');
            });
        }

        if (! Schema::hasTable('system_announcement_dismissals')) {
            Schema::create('system_announcement_dismissals', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('announcement_id')->constrained('system_announcements')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->timestamp('dismissed_at')->useCurrent();

                $table->unique(['announcement_id', 'user_id'], 'uq_announcement_user_dismissal');
                $table->index('user_id', 'idx_announcement_dismissals_user');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('system_announcement_dismissals');
        Schema::dropIfExists('system_announcements');

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'preferences')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropColumn('preferences');
            });
        }
    }
};
