<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('training_runs', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('experiment_id')->nullable();
            $table->foreignId('feature_set_version_id')->constrained()->cascadeOnDelete();
            $table->uuid('feature_build_run_id');
            $table->timestampTz('dataset_start_ts')->nullable();
            $table->timestampTz('dataset_end_ts')->nullable();
            $table->unsignedInteger('train_rows')->default(0);
            $table->unsignedInteger('validation_rows')->default(0);
            $table->string('algorithm', 50);
            $table->string('algorithm_version', 30)->default('v1');
            $table->json('hyperparams')->nullable();
            $table->string('status', 30)->index();
            $table->string('mlflow_run_id', 120)->nullable();
            $table->text('artifact_uri')->nullable();
            $table->json('metrics')->nullable();
            $table->json('benchmark_metrics')->nullable();
            $table->json('ranking_policy')->nullable();
            $table->timestampTz('started_at');
            $table->timestampTz('finished_at')->nullable();
            $table->timestamps();

            $table->foreign('feature_build_run_id')->references('id')->on('feature_build_runs')->cascadeOnDelete();
            $table->index(['feature_set_version_id', 'started_at']);
            $table->index(['feature_build_run_id', 'started_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('training_runs');
    }
};
