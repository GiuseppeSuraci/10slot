<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calibration_runs', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('training_run_id');
            $table->string('calibration_method', 40);
            $table->string('status', 30)->index();
            $table->json('metrics_before_json');
            $table->json('metrics_after_json');
            $table->text('artifact_uri')->nullable();
            $table->timestamps();

            $table->foreign('training_run_id')->references('id')->on('training_runs')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calibration_runs');
    }
};
