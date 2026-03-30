<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('system_modes')) {
            return;
        }

        Schema::create('system_modes', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('mode_name', 30)->unique();
            $table->boolean('is_active')->default(false);
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_modes');
    }
};
