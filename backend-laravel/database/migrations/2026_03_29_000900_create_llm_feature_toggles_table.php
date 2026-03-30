<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('llm_feature_toggles', function (Blueprint $table): void {
            $table->id();
            $table->string('feature_code', 60)->unique();
            $table->string('name', 120);
            $table->boolean('is_enabled')->default(false);
            $table->foreignId('provider_id')->nullable()->constrained('llm_providers')->nullOnDelete();
            $table->foreignId('model_id')->nullable()->constrained('llm_models')->nullOnDelete();
            $table->json('config')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('llm_feature_toggles');
    }
};
