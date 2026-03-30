<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('drift_alerts')) {
            return;
        }

        Schema::create('drift_alerts', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('active_model_registry_id');
            $table->string('alert_level', 20);
            $table->string('alert_type', 40);
            $table->jsonb('observed_metrics_json');
            $table->jsonb('baseline_metrics_json');
            $table->jsonb('delta_json');
            $table->jsonb('recommendation_json')->nullable();
            $table->string('status', 20);
            $table->timestamps();

            $table->foreign('active_model_registry_id')->references('id')->on('active_model_registry')->cascadeOnDelete();
            $table->index('active_model_registry_id');
            $table->index('alert_level');
            $table->index('status');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drift_alerts');
    }
};
