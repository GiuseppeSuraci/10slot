<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('feature_set_comparisons')) {
            return;
        }

        Schema::create('feature_set_comparisons', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('primary_feature_set_version_id')->constrained('feature_set_versions')->cascadeOnDelete();
            $table->foreignId('secondary_feature_set_version_id')->constrained('feature_set_versions')->cascadeOnDelete();
            $table->string('comparison_scope', 40);
            $table->json('comparison_json');
            $table->timestamps();

            $table->index('primary_feature_set_version_id');
            $table->index('secondary_feature_set_version_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feature_set_comparisons');
    }
};
