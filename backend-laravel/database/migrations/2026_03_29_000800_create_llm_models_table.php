<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('llm_models', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('llm_provider_id')->constrained()->cascadeOnDelete();
            $table->string('code', 60);
            $table->string('name', 120);
            $table->unsignedInteger('context_window')->nullable();
            $table->boolean('supports_json')->default(true);
            $table->boolean('supports_tools')->default(false);
            $table->string('status', 30)->default('disabled');
            $table->timestamps();

            $table->unique(['llm_provider_id', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('llm_models');
    }
};
