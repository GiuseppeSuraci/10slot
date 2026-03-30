<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('backtest_runs', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('experiment_id')->nullable();
            $table->uuid('model_registry_id')->nullable();
            $table->foreignId('feature_set_version_id')->constrained()->cascadeOnDelete();
            $table->uuid('feature_build_run_id');
            $table->foreignId('benchmark_id')->nullable()->constrained('benchmarks')->nullOnDelete();
            $table->string('run_scope', 30);
            $table->string('window_strategy', 30);
            $table->json('config');
            $table->string('status', 30)->index();
            $table->json('aggregate_metrics')->nullable();
            $table->json('benchmark_comparison')->nullable();
            $table->timestampTz('started_at');
            $table->timestampTz('finished_at')->nullable();
            $table->timestamps();

            $table->foreign('feature_build_run_id')->references('id')->on('feature_build_runs')->cascadeOnDelete();
            $table->foreign('model_registry_id')->references('id')->on('model_registry')->nullOnDelete();
            $table->index(['feature_set_version_id', 'started_at']);
            $table->index(['feature_build_run_id', 'started_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('backtest_runs');
    }
};
