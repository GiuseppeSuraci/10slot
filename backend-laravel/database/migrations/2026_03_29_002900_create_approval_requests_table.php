<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('approval_requests')) {
            return;
        }

        Schema::create('approval_requests', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('model_registry_id');
            $table->uuid('candidate_evaluation_id')->nullable();
            $table->string('request_type', 40);
            $table->string('status', 30);
            $table->timestampTz('requested_at');
            $table->timestampTz('expires_at')->nullable();
            $table->unsignedBigInteger('requested_by')->nullable();
            $table->unsignedBigInteger('decided_by')->nullable();
            $table->timestampTz('decided_at')->nullable();
            $table->text('decision_reason')->nullable();
            $table->jsonb('context_json')->nullable();
            $table->timestamps();

            $table->foreign('model_registry_id')->references('id')->on('model_registry')->cascadeOnDelete();
            $table->foreign('candidate_evaluation_id')->references('id')->on('candidate_evaluations')->nullOnDelete();
            $table->index('status');
            $table->index('requested_at');
            $table->index('model_registry_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_requests');
    }
};
