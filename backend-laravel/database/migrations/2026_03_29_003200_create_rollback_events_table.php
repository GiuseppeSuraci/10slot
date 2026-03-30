<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('rollback_events')) {
            return;
        }

        Schema::create('rollback_events', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('from_model_registry_id');
            $table->uuid('to_model_registry_id');
            $table->uuid('active_model_registry_id')->nullable();
            $table->string('trigger_type', 40);
            $table->jsonb('observed_degradation_json')->nullable();
            $table->text('rollback_reason');
            $table->timestampTz('executed_at');
            $table->timestamps();

            $table->foreign('from_model_registry_id')->references('id')->on('model_registry')->cascadeOnDelete();
            $table->foreign('to_model_registry_id')->references('id')->on('model_registry')->cascadeOnDelete();
            $table->foreign('active_model_registry_id')->references('id')->on('active_model_registry')->nullOnDelete();
            $table->index('from_model_registry_id');
            $table->index('to_model_registry_id');
            $table->index('executed_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rollback_events');
    }
};
