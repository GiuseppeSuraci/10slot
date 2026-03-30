<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('feature_usefulness_runs')) {
            return;
        }

        Schema::create('feature_usefulness_runs', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('feature_set_version_id')->constrained('feature_set_versions')->cascadeOnDelete();
            $table->uuid('source_training_run_id')->nullable();
            $table->uuid('source_backtest_run_id')->nullable();
            $table->string('status', 30);
            $table->string('method', 40);
            $table->json('summary_json')->nullable();
            $table->timestamps();

            $table->index('feature_set_version_id');
            $table->index('status');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feature_usefulness_runs');
    }
};
