<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('data_quality_issues')) {
            return;
        }

        Schema::create('data_quality_issues', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('data_source_id')->nullable()->constrained('data_sources')->nullOnDelete();
            $table->uuid('source_sync_run_id')->nullable();
            $table->foreign('source_sync_run_id')->references('id')->on('source_sync_runs')->nullOnDelete();
            $table->string('issue_type', 40);
            $table->string('severity', 20);
            $table->unsignedBigInteger('draw_id')->nullable();
            $table->timestampTz('draw_ts')->nullable();
            $table->string('issue_key', 120)->nullable();
            $table->text('summary');
            $table->json('payload_json')->nullable();
            $table->string('status', 20);
            $table->timestampTz('detected_at');
            $table->timestamps();

            $table->index('issue_type');
            $table->index('severity');
            $table->index('status');
            $table->index('detected_at');
            $table->index('draw_ts');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('data_quality_issues');
    }
};
