<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('letter_formats')) {
            Schema::create('letter_formats', function (Blueprint $table) {
                $table->id();
                $table->string('name', 128);
                $table->string('code', 32)->unique();
                $table->string('pattern', 255);
                $table->string('default_prefix', 64)->default('INSTANSI');
                $table->unsignedTinyInteger('padding_length')->default(3);
                $table->string('reset_frequency', 20)->default('yearly');
                $table->unsignedInteger('current_sequence')->default(0);
                $table->date('last_reset_at')->nullable();
                $table->boolean('is_active')->default(true);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('letter_formats');
    }
};
