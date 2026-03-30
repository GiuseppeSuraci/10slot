<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('source_sync_checkpoints')) {
            return;
        }

        Schema::create('source_sync_checkpoints', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('data_source_id')->constrained('data_sources')->cascadeOnDelete();
            $table->string('checkpoint_type', 30);
            $table->timestampTz('last_synced_ts')->nullable();
            $table->uuid('last_successful_run_id')->nullable();
            $table->foreign('last_successful_run_id')->references('id')->on('source_sync_runs')->nullOnDelete();
            $table->json('checkpoint_json')->nullable();
            $table->timestamps();

            $table->unique(['data_source_id', 'checkpoint_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('source_sync_checkpoints');
    }
};
