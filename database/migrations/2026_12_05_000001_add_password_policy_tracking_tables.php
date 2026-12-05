<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'password_changed_at')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->timestamp('password_changed_at')->nullable()->after('must_change_password');
            });

            DB::table('users')
                ->whereNull('password_changed_at')
                ->update(['password_changed_at' => now()]);
        }

        if (! Schema::hasTable('password_histories')) {
            Schema::create('password_histories', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('password_hash', 255);
                $table->timestamp('created_at')->nullable();

                $table->index(['user_id', 'created_at'], 'idx_password_histories_user_created');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('password_histories');

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'password_changed_at')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropColumn('password_changed_at');
            });
        }
    }
};
