<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feature_build_runs', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('feature_set_version_id')->constrained()->cascadeOnDelete();
            $table->foreignId('data_source_id')->nullable()->constrained()->nullOnDelete();
            $table->timestampTz('started_at')->nullable()->index();
            $table->timestampTz('finished_at')->nullable();
            $table->string('status', 30)->index();
            $table->timestampTz('draw_range_start_ts')->nullable();
            $table->timestampTz('draw_range_end_ts')->nullable();
            $table->unsignedInteger('total_draws_processed')->default(0);
            $table->unsignedBigInteger('total_rows_generated')->default(0);
            $table->decimal('completeness_ratio', 8, 6)->nullable();
            $table->string('contract_version', 30)->default('v1');
            $table->string('quant_request_id', 80)->nullable();
            $table->string('checksum', 128)->nullable();
            $table->text('error_summary')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['feature_set_version_id', 'started_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feature_build_runs');
    }
};
