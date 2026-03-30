<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('scheduled_jobs_registry')) {
            return;
        }

        Schema::create('scheduled_jobs_registry', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('job_key', 80)->unique();
            $table->string('title', 120);
            $table->text('description')->nullable();
            $table->string('schedule_expression', 120);
            $table->boolean('is_enabled')->default(true);
            $table->timestampTz('last_run_at')->nullable();
            $table->timestampTz('next_run_at')->nullable();
            $table->string('last_status', 30)->nullable();
            $table->json('last_summary_json')->nullable();
            $table->timestamps();

            $table->index('is_enabled');
            $table->index('next_run_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scheduled_jobs_registry');
    }
};
