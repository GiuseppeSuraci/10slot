<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('draws', function (Blueprint $table): void {
            $table->id();
            $table->uuid('ingest_run_id')->nullable();
            $table->foreignId('data_source_id')->constrained()->cascadeOnDelete();
            $table->timestampTz('draw_ts')->unique();
            $table->date('draw_date')->index();
            $table->time('draw_time');
            $table->unsignedBigInteger('local_progressive_index')->unique();
            $table->json('numbers_json');
            $table->json('numbers_sorted_json');
            $table->unsignedTinyInteger('numbers_count')->default(20);
            $table->string('row_checksum', 128)->unique();
            $table->string('source_name', 80);
            $table->json('source_payload_json')->nullable();
            $table->string('ingest_status', 30)->index();
            $table->string('validation_status', 30)->index();
            $table->boolean('is_valid')->default(false);
            $table->timestamps();

            $table->foreign('ingest_run_id')->references('id')->on('ingest_runs')->nullOnDelete();
            $table->index(['draw_date', 'draw_time']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('draws');
    }
};
