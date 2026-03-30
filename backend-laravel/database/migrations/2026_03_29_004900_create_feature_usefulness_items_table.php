<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('feature_usefulness_items')) {
            return;
        }

        Schema::create('feature_usefulness_items', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('feature_usefulness_run_id');
            $table->foreign('feature_usefulness_run_id')->references('id')->on('feature_usefulness_runs')->cascadeOnDelete();
            $table->string('feature_name', 120);
            $table->string('feature_group', 80)->nullable();
            $table->decimal('usefulness_score', 12, 6)->nullable();
            $table->decimal('stability_score', 12, 6)->nullable();
            $table->decimal('redundancy_score', 12, 6)->nullable();
            $table->decimal('null_ratio', 12, 6)->nullable();
            $table->string('recommendation', 30)->nullable();
            $table->json('summary_json')->nullable();
            $table->timestamps();

            $table->index('feature_usefulness_run_id');
            $table->index('feature_name');
            $table->index('feature_group');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feature_usefulness_items');
    }
};
