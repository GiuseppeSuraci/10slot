<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('draw_numbers', function (Blueprint $table): void {
            $table->string('number_group', 20)->default('main')->after('draw_id');
        });

        DB::table('draw_numbers')->update(['number_group' => 'main']);

        Schema::table('draw_numbers', function (Blueprint $table): void {
            $table->dropUnique('draw_numbers_draw_id_is_sorted_position_unique');
            $table->dropUnique('draw_numbers_draw_id_is_sorted_number_unique');
            $table->unique(['draw_id', 'number_group', 'position'], 'draw_numbers_group_position_unique');
            $table->unique(['draw_id', 'number_group', 'number'], 'draw_numbers_group_number_unique');
        });
    }

    public function down(): void
    {
        Schema::table('draw_numbers', function (Blueprint $table): void {
            $table->dropUnique('draw_numbers_group_position_unique');
            $table->dropUnique('draw_numbers_group_number_unique');
            $table->unique(['draw_id', 'is_sorted', 'position']);
            $table->unique(['draw_id', 'is_sorted', 'number']);
            $table->dropColumn('number_group');
        });
    }
};
