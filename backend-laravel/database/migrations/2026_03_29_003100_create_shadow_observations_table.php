<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('shadow_observations')) {
            return;
        }

        Schema::create('shadow_observations', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('shadow_run_id');
            $table->foreignId('observed_draw_id')->nullable()->constrained('draws')->nullOnDelete();
            $table->timestampTz('observed_at');
            $table->jsonb('active_payload_json');
            $table->jsonb('candidate_payload_json');
            $table->jsonb('comparison_json')->nullable();
            $table->timestamps();

            $table->foreign('shadow_run_id')->references('id')->on('shadow_runs')->cascadeOnDelete();
            $table->index('shadow_run_id');
            $table->index('observed_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shadow_observations');
    }
};
