<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('run_reports', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('run_type', 40);
            $table->uuid('run_id');
            $table->string('report_kind', 40);
            $table->json('summary_json');
            $table->json('llm_summary_json')->nullable();
            $table->timestamps();

            $table->index('run_type');
            $table->index('run_id');
            $table->index('report_kind');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('run_reports');
    }
};
