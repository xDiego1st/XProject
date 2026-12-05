<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('web_analytics_visits')) {
            Schema::create('web_analytics_visits', function (Blueprint $table) {
                $table->id();
                $table->string('method', 16)->nullable()->index();
                $table->string('path', 500)->nullable();
                $table->text('url')->nullable();
                $table->text('referer')->nullable();
                $table->string('device', 80)->nullable()->index();
                $table->string('platform', 80)->nullable();
                $table->string('browser', 80)->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('visited_at')->useCurrent();
                $table->timestamps();

                $table->index(['visited_at', 'ip_address'], 'idx_web_visits_date_ip');
                $table->index(['visited_at', 'browser'], 'idx_web_visits_date_browser');
                $table->index(['visited_at', 'platform'], 'idx_web_visits_date_platform');
            });
        }

        // Temporary compatibility table until Phase 7D transitions VisitorDeviceCenter from shetabit_visits
        $shetabitTable = config('visitor.table_name', 'shetabit_visits');
        if (! Schema::hasTable($shetabitTable)) {
            Schema::create($shetabitTable, function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->string('method')->nullable()->index();
                $table->text('request')->nullable();
                $table->text('url')->nullable();
                $table->text('referer')->nullable();
                $table->text('languages')->nullable();
                $table->text('useragent')->nullable();
                $table->text('headers')->nullable();
                $table->text('device')->nullable();
                $table->text('platform')->nullable();
                $table->text('browser')->nullable();
                $table->string('ip', 45)->nullable();
                $table->json('geo_raw')->nullable();
                $table->nullableMorphs('visitable');
                $table->nullableMorphs('visitor');
                $table->timestamps();

                $table->index('created_at', 'idx_visits_created_at');
                $table->index(['created_at', 'ip'], 'idx_visits_created_at_ip');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists(config('visitor.table_name', 'shetabit_visits'));
        Schema::dropIfExists('web_analytics_visits');
    }
};
