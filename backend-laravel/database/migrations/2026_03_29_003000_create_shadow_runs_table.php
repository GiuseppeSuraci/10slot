<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('shadow_runs')) {
            return;
        }

        Schema::create('shadow_runs', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('model_registry_id');
            $table->uuid('active_model_registry_id')->nullable();
            $table->uuid('source_backtest_run_id')->nullable();
            $table->string('status', 30);
            $table->timestampTz('shadow_start_ts');
            $table->timestampTz('shadow_end_ts')->nullable();
            $table->unsignedInteger('observations_count')->default(0);
            $table->jsonb('performance_summary_json')->nullable();
            $table->jsonb('benchmark_comparison_json')->nullable();
            $table->string('decision_hint', 40)->nullable();
            $table->timestamps();

            $table->foreign('model_registry_id')->references('id')->on('model_registry')->cascadeOnDelete();
            $table->foreign('active_model_registry_id')->references('id')->on('active_model_registry')->nullOnDelete();
            $table->foreign('source_backtest_run_id')->references('id')->on('backtest_runs')->nullOnDelete();
            $table->index('status');
            $table->index('model_registry_id');
            $table->index('shadow_start_ts');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shadow_runs');
    }
};
