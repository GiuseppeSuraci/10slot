<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ingest_runs', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('data_source_id')->constrained()->cascadeOnDelete();
            $table->string('run_type', 30);
            $table->timestampTz('started_at')->nullable()->index();
            $table->timestampTz('finished_at')->nullable();
            $table->string('status', 30)->index();
            $table->timestampTz('requested_range_start')->nullable();
            $table->timestampTz('requested_range_end')->nullable();
            $table->unsignedInteger('fetched_count')->default(0);
            $table->unsignedInteger('inserted_count')->default(0);
            $table->unsignedInteger('updated_count')->default(0);
            $table->unsignedInteger('rejected_count')->default(0);
            $table->text('error_summary')->nullable();
            $table->string('payload_checksum', 128)->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['data_source_id', 'started_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ingest_runs');
    }
};
