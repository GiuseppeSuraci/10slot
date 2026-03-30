<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('run_comparisons', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('comparison_name', 160);
            $table->string('comparison_scope', 40);
            $table->uuid('primary_run_id');
            $table->uuid('secondary_run_id')->nullable();
            $table->json('comparison_json');
            $table->timestamps();

            $table->foreign('primary_run_id')->references('id')->on('backtest_runs')->cascadeOnDelete();
            $table->foreign('secondary_run_id')->references('id')->on('backtest_runs')->nullOnDelete();
            $table->index('primary_run_id');
            $table->index('secondary_run_id');
            $table->index('comparison_scope');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('run_comparisons');
    }
};
