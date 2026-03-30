<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('promotion_workflow_events')) {
            return;
        }

        Schema::create('promotion_workflow_events', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('model_registry_id');
            $table->uuid('candidate_evaluation_id')->nullable();
            $table->uuid('approval_request_id')->nullable();
            $table->uuid('shadow_run_id')->nullable();
            $table->string('event_type', 40);
            $table->string('from_state', 40)->nullable();
            $table->string('to_state', 40)->nullable();
            $table->text('event_reason')->nullable();
            $table->jsonb('payload_json')->nullable();
            $table->timestamps();

            $table->foreign('model_registry_id')->references('id')->on('model_registry')->cascadeOnDelete();
            $table->foreign('candidate_evaluation_id')->references('id')->on('candidate_evaluations')->nullOnDelete();
            $table->foreign('approval_request_id')->references('id')->on('approval_requests')->nullOnDelete();
            $table->foreign('shadow_run_id')->references('id')->on('shadow_runs')->nullOnDelete();
            $table->index('model_registry_id');
            $table->index('event_type');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promotion_workflow_events');
    }
};
