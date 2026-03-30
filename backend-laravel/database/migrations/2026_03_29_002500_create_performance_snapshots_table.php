<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('performance_snapshots', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('candidate_id')->nullable();
            $table->uuid('active_candidate_id')->nullable();
            $table->string('source_run_type', 40);
            $table->uuid('source_run_id');
            $table->date('snapshot_date');
            $table->json('key_metrics_json');
            $table->json('stability_json');
            $table->json('benchmark_position_json');
            $table->timestamps();

            $table->index('source_run_id');
            $table->index('snapshot_date');
            $table->index('source_run_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('performance_snapshots');
    }
};
