<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('active_monitor_events')) {
            return;
        }

        Schema::create('active_monitor_events', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('active_model_registry_id');
            $table->string('monitor_type', 40);
            $table->string('severity', 20);
            $table->jsonb('summary_json');
            $table->string('status', 20);
            $table->timestampTz('observed_at');
            $table->timestamps();

            $table->foreign('active_model_registry_id')->references('id')->on('active_model_registry')->cascadeOnDelete();
            $table->index('active_model_registry_id');
            $table->index('severity');
            $table->index('observed_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('active_monitor_events');
    }
};
