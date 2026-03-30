<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('orchestration_runs')) {
            return;
        }

        Schema::create('orchestration_runs', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('orchestration_type', 40);
            $table->string('status', 30);
            $table->timestampTz('started_at');
            $table->timestampTz('finished_at')->nullable();
            $table->string('triggered_by', 30);
            $table->json('trigger_context_json')->nullable();
            $table->json('summary_json')->nullable();
            $table->text('error_summary')->nullable();
            $table->timestamps();

            $table->index('orchestration_type');
            $table->index('status');
            $table->index('started_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orchestration_runs');
    }
};
