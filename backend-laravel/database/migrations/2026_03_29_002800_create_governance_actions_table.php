<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('governance_actions')) {
            return;
        }

        Schema::create('governance_actions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('action_type', 40);
            $table->uuid('model_registry_id');
            $table->uuid('candidate_evaluation_id')->nullable();
            $table->unsignedBigInteger('performed_by')->nullable();
            $table->text('reason')->nullable();
            $table->json('before_json')->nullable();
            $table->json('after_json')->nullable();
            $table->timestamps();

            $table->foreign('model_registry_id')->references('id')->on('model_registry')->cascadeOnDelete();
            $table->foreign('candidate_evaluation_id')->references('id')->on('candidate_evaluations')->nullOnDelete();
            $table->index('action_type');
            $table->index('model_registry_id');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('governance_actions');
    }
};
