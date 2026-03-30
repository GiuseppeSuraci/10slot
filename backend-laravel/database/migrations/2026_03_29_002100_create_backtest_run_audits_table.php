<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('backtest_run_audits', function (Blueprint $table): void {
            $table->id();
            $table->uuid('backtest_run_id');
            $table->string('action', 80);
            $table->json('payload_json')->nullable();
            $table->timestampTz('created_at')->default(DB::raw('CURRENT_TIMESTAMP'));

            $table->foreign('backtest_run_id')->references('id')->on('backtest_runs')->cascadeOnDelete();
            $table->index(['backtest_run_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('backtest_run_audits');
    }
};
