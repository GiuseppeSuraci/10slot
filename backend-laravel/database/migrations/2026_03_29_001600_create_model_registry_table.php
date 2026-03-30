<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('model_registry', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('training_run_id');
            $table->string('model_name', 120);
            $table->string('model_version', 40);
            $table->string('stage', 30)->index();
            $table->boolean('is_active')->default(false)->index();
            $table->text('storage_uri');
            $table->json('signature_json')->nullable();
            $table->json('training_metrics')->nullable();
            $table->json('benchmark_metrics')->nullable();
            $table->string('promotion_decision', 30)->nullable();
            $table->text('promotion_reason')->nullable();
            $table->timestampTz('promoted_at')->nullable();
            $table->timestampTz('retired_at')->nullable();
            $table->timestamps();

            $table->foreign('training_run_id')->references('id')->on('training_runs')->cascadeOnDelete();
            $table->unique(['model_name', 'model_version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('model_registry');
    }
};
