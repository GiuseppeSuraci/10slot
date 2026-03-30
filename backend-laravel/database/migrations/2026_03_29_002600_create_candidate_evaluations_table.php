<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('candidate_evaluations', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('model_registry_id');
            $table->uuid('latest_backtest_run_id')->nullable();
            $table->uuid('latest_improvement_event_id')->nullable();
            $table->string('evaluation_status', 40);
            $table->decimal('governance_score', 8, 4)->nullable();
            $table->decimal('promotable_score', 8, 4)->nullable();
            $table->decimal('stability_score', 8, 4)->nullable();
            $table->decimal('benchmark_score', 8, 4)->nullable();
            $table->decimal('confidence_score', 8, 4)->nullable();
            $table->string('decision_hint', 40);
            $table->text('decision_reason')->nullable();
            $table->json('gates_json');
            $table->json('summary_json');
            $table->timestampTz('evaluated_at');
            $table->timestamps();

            $table->foreign('model_registry_id')->references('id')->on('model_registry')->cascadeOnDelete();
            $table->foreign('latest_backtest_run_id')->references('id')->on('backtest_runs')->nullOnDelete();
            $table->foreign('latest_improvement_event_id')->references('id')->on('improvement_events')->nullOnDelete();
            $table->unique('model_registry_id');
            $table->index('evaluation_status');
            $table->index('evaluated_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('candidate_evaluations');
    }
};
