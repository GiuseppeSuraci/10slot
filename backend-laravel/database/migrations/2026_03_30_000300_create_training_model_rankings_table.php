<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('training_model_rankings', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('ranking_scope', 40)->index();
            $table->foreignId('feature_set_version_id')->nullable()->constrained()->nullOnDelete();
            $table->string('algorithm_family', 50)->nullable()->index();
            $table->uuid('champion_training_run_id')->nullable();
            $table->json('ranking_json');
            $table->timestamps();

            $table->foreign('champion_training_run_id')->references('id')->on('training_runs')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('training_model_rankings');
    }
};
