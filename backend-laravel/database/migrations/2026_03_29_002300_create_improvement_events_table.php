<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('improvement_events', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('candidate_id')->nullable();
            $table->uuid('previous_run_id')->nullable();
            $table->uuid('current_run_id');
            $table->string('event_type', 40);
            $table->string('significance', 30);
            $table->json('summary_json');
            $table->timestamps();

            $table->foreign('previous_run_id')->references('id')->on('backtest_runs')->nullOnDelete();
            $table->foreign('current_run_id')->references('id')->on('backtest_runs')->cascadeOnDelete();
            $table->index('current_run_id');
            $table->index('previous_run_id');
            $table->index('event_type');
            $table->index('significance');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('improvement_events');
    }
};
