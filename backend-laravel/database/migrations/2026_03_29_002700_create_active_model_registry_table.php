<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('active_model_registry', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('model_registry_id');
            $table->timestampTz('activated_at');
            $table->timestampTz('deactivated_at')->nullable();
            $table->text('activation_reason');
            $table->text('deactivation_reason')->nullable();
            $table->string('state', 30);
            $table->json('baseline_metrics_json');
            $table->timestamps();

            $table->foreign('model_registry_id')->references('id')->on('model_registry')->cascadeOnDelete();
            $table->index('state');
            $table->index('activated_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('active_model_registry');
    }
};
