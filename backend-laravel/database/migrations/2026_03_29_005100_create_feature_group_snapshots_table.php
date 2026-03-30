<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('feature_group_snapshots')) {
            return;
        }

        Schema::create('feature_group_snapshots', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('feature_set_version_id')->constrained('feature_set_versions')->cascadeOnDelete();
            $table->date('snapshot_date');
            $table->json('summary_json');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feature_group_snapshots');
    }
};
