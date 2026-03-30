<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('orchestration_steps')) {
            return;
        }

        Schema::create('orchestration_steps', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('orchestration_run_id');
            $table->string('step_key', 60);
            $table->string('status', 30);
            $table->timestampTz('started_at');
            $table->timestampTz('finished_at')->nullable();
            $table->json('payload_json')->nullable();
            $table->json('result_json')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->foreign('orchestration_run_id')->references('id')->on('orchestration_runs')->cascadeOnDelete();
            $table->index('orchestration_run_id');
            $table->index('step_key');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orchestration_steps');
    }
};
