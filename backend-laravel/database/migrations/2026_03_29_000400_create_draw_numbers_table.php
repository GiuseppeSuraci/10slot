<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('draw_numbers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('draw_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('number');
            $table->unsignedTinyInteger('position');
            $table->boolean('is_sorted')->default(true);
            $table->timestampTz('created_at')->nullable();

            $table->unique(['draw_id', 'is_sorted', 'position']);
            $table->unique(['draw_id', 'is_sorted', 'number']);
            $table->index(['number', 'draw_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('draw_numbers');
    }
};
