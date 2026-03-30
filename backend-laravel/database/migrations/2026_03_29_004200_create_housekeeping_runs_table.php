<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('housekeeping_runs')) {
            return;
        }

        Schema::create('housekeeping_runs', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('run_type', 40);
            $table->string('status', 30);
            $table->json('summary_json')->nullable();
            $table->timestampTz('started_at');
            $table->timestampTz('finished_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('housekeeping_runs');
    }
};
