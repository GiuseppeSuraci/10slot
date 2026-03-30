<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('model_family_snapshots', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->date('snapshot_date');
            $table->string('algorithm_family', 50)->index();
            $table->json('summary_json');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('model_family_snapshots');
    }
};
