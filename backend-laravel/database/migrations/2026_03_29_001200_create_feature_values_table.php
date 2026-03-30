<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feature_values', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('feature_set_version_id')->constrained()->cascadeOnDelete();
            $table->uuid('feature_build_run_id');
            $table->foreignId('draw_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('number');
            $table->json('feature_vector');
            $table->json('target_vector');
            $table->string('dataset_role', 20)->nullable();
            $table->timestampTz('generated_at');
            $table->string('checksum', 128)->nullable();
            $table->timestamps();

            $table->foreign('feature_build_run_id')->references('id')->on('feature_build_runs')->cascadeOnDelete();
            $table->unique(['feature_set_version_id', 'draw_id', 'number']);
            $table->index(['draw_id']);
            $table->index(['number']);
            $table->index(['feature_set_version_id']);
            $table->index(['feature_build_run_id']);
            $table->index(['dataset_role']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feature_values');
    }
};
