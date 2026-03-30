<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('backtest_predictions', function (Blueprint $table): void {
            $table->id();
            $table->uuid('backtest_run_id');
            $table->foreignId('backtest_window_id')->constrained('backtest_windows')->cascadeOnDelete();
            $table->foreignId('draw_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('number');
            $table->decimal('score', 12, 8);
            $table->unsignedSmallInteger('rank');
            $table->boolean('in_shortlist')->default(false);
            $table->boolean('is_hit')->default(false);
            $table->unsignedTinyInteger('target_value');
            $table->decimal('benchmark_score', 12, 8)->nullable();
            $table->json('prediction_meta')->nullable();
            $table->timestamps();

            $table->foreign('backtest_run_id')->references('id')->on('backtest_runs')->cascadeOnDelete();
            $table->unique(['backtest_run_id', 'draw_id', 'number']);
            $table->index('draw_id');
            $table->index('number');
            $table->index('rank');
            $table->index('backtest_window_id');
            $table->index('backtest_run_id');
        });

        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE backtest_predictions ADD CONSTRAINT backtest_predictions_number_check CHECK (number BETWEEN 1 AND 90)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('backtest_predictions');
    }
};
