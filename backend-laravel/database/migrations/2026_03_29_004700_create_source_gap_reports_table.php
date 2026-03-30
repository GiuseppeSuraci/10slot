<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('source_gap_reports')) {
            return;
        }

        Schema::create('source_gap_reports', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('data_source_id')->constrained('data_sources')->cascadeOnDelete();
            $table->uuid('source_sync_run_id')->nullable();
            $table->foreign('source_sync_run_id')->references('id')->on('source_sync_runs')->nullOnDelete();
            $table->timestampTz('gap_start_ts');
            $table->timestampTz('gap_end_ts');
            $table->integer('expected_draws_count');
            $table->integer('missing_draws_count');
            $table->string('status', 20)->default('open');
            $table->json('payload_json')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('source_gap_reports');
    }
};
