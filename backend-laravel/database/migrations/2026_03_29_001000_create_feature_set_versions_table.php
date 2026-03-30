<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feature_set_versions', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 80)->unique();
            $table->string('name', 140);
            $table->string('version', 30);
            $table->string('status', 30)->index();
            $table->text('description')->nullable();
            $table->json('lookback_config');
            $table->json('feature_schema');
            $table->json('build_params')->nullable();
            $table->boolean('point_in_time_safe')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feature_set_versions');
    }
};
