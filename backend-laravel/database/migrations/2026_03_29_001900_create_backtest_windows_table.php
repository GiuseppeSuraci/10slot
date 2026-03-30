<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('backtest_windows', function (Blueprint $table): void {
            $table->id();
            $table->uuid('backtest_run_id');
            $table->unsignedInteger('window_index');
            $table->timestampTz('train_start_ts')->nullable();
            $table->timestampTz('train_end_ts')->nullable();
            $table->timestampTz('test_start_ts');
            $table->timestampTz('test_end_ts');
            $table->unsignedInteger('train_draw_count');
            $table->unsignedInteger('test_draw_count');
            $table->json('metrics')->nullable();
            $table->json('benchmark_metrics')->nullable();
            $table->timestamps();

            $table->foreign('backtest_run_id')->references('id')->on('backtest_runs')->cascadeOnDelete();
            $table->unique(['backtest_run_id', 'window_index']);
            $table->index('backtest_run_id');
            $table->index('window_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('backtest_windows');
    }
};
