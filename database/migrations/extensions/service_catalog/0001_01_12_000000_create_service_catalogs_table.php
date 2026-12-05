<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('service_catalogs')) {
            Schema::create('service_catalogs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('parent_id')->nullable()->constrained('service_catalogs')->cascadeOnDelete();
                $table->foreignId('form_id')->nullable()->constrained('forms')->nullOnDelete();
                $table->string('name');
                $table->string('type')->nullable();
                $table->boolean('is_active')->default(true);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
            });
        } else {
            Schema::table('service_catalogs', function (Blueprint $table) {
                if (Schema::hasColumn('service_catalogs', 'price_umum')) {
                    $table->dropColumn('price_umum');
                }
                if (Schema::hasColumn('service_catalogs', 'price_komersil')) {
                    $table->dropColumn('price_komersil');
                }
                if (! Schema::hasColumn('service_catalogs', 'deleted_at')) {
                    $table->softDeletes();
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('service_catalogs');
    }
};
