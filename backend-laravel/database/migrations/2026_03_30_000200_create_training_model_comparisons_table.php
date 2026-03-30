<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('training_model_comparisons', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('comparison_scope', 40)->index();
            $table->uuid('primary_training_run_id');
            $table->uuid('secondary_training_run_id')->nullable();
            $table->json('comparison_json');
            $table->uuid('champion_training_run_id')->nullable();
            $table->timestamps();

            $table->foreign('primary_training_run_id')->references('id')->on('training_runs')->cascadeOnDelete();
            $table->foreign('secondary_training_run_id')->references('id')->on('training_runs')->nullOnDelete();
            $table->foreign('champion_training_run_id')->references('id')->on('training_runs')->nullOnDelete();
            $table->index(['primary_training_run_id', 'secondary_training_run_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('training_model_comparisons');
    }
};
