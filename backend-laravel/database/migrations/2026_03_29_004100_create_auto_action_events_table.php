<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('auto_action_events')) {
            return;
        }

        Schema::create('auto_action_events', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('action_type', 40);
            $table->uuid('model_registry_id')->nullable();
            $table->uuid('candidate_evaluation_id')->nullable();
            $table->uuid('approval_request_id')->nullable();
            $table->uuid('orchestration_run_id')->nullable();
            $table->string('action_status', 30);
            $table->text('reason')->nullable();
            $table->json('context_json')->nullable();
            $table->timestamps();

            $table->foreign('model_registry_id')->references('id')->on('model_registry')->nullOnDelete();
            $table->foreign('candidate_evaluation_id')->references('id')->on('candidate_evaluations')->nullOnDelete();
            $table->foreign('approval_request_id')->references('id')->on('approval_requests')->nullOnDelete();
            $table->foreign('orchestration_run_id')->references('id')->on('orchestration_runs')->nullOnDelete();
            $table->index('action_type');
            $table->index('action_status');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auto_action_events');
    }
};
