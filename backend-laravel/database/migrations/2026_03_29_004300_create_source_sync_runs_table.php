<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('source_sync_runs')) {
            return;
        }

        Schema::create('source_sync_runs', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('data_source_id')->constrained('data_sources')->cascadeOnDelete();
            $table->string('sync_type', 30);
            $table->string('sync_scope', 30);
            $table->timestampTz('requested_start_ts')->nullable();
            $table->timestampTz('requested_end_ts')->nullable();
            $table->timestampTz('actual_start_ts')->nullable();
            $table->timestampTz('actual_end_ts')->nullable();
            $table->string('status', 30);
            $table->integer('fetched_count')->default(0);
            $table->integer('inserted_count')->default(0);
            $table->integer('updated_count')->default(0);
            $table->integer('rejected_count')->default(0);
            $table->integer('duplicate_count')->default(0);
            $table->integer('gap_count')->default(0);
            $table->decimal('quality_score', 8, 4)->nullable();
            $table->string('checksum', 128)->nullable();
            $table->text('error_summary')->nullable();
            $table->json('quality_summary_json')->nullable();
            $table->json('meta')->nullable();
            $table->timestampTz('started_at');
            $table->timestampTz('finished_at')->nullable();
            $table->timestamps();

            $table->index('data_source_id');
            $table->index('status');
            $table->index('started_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('source_sync_runs');
    }
};
