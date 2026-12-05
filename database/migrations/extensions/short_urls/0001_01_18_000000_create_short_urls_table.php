<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('short_urls')) {
            Schema::create('short_urls', function (Blueprint $table) {
                $table->id();
                $table->string('code')->unique();
                $table->text('original_url');
                $table->unsignedBigInteger('clicks_count')->default(0);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('expires_at')->nullable();
                $table->timestamps();
            });
        } else {
            Schema::table('short_urls', function (Blueprint $table) {
                if (! Schema::hasColumn('short_urls', 'clicks_count')) {
                    $table->unsignedBigInteger('clicks_count')->default(0)->after('original_url');
                }
                if (! Schema::hasColumn('short_urls', 'created_by')) {
                    $table->foreignId('created_by')->nullable()->after('clicks_count')->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn('short_urls', 'expires_at')) {
                    $table->timestamp('expires_at')->nullable()->after('created_by');
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('short_urls');
    }
};
