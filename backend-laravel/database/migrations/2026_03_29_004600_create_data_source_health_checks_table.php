<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('data_source_health_checks')) {
            return;
        }

        Schema::create('data_source_health_checks', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('data_source_id')->constrained('data_sources')->cascadeOnDelete();
            $table->string('status', 30);
            $table->integer('latency_ms')->nullable();
            $table->json('details_json')->nullable();
            $table->timestampTz('checked_at');
            $table->timestamps();

            $table->index('data_source_id');
            $table->index('checked_at');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('data_source_health_checks');
    }
};
