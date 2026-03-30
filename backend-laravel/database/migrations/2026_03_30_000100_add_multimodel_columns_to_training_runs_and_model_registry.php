<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('training_runs', function (Blueprint $table): void {
            $table->string('algorithm_family', 50)->nullable()->after('algorithm');
            $table->string('algorithm_name', 80)->nullable()->after('algorithm_family');
            $table->string('training_mode', 40)->default('single_model')->after('algorithm_version');
            $table->boolean('calibration_enabled')->default(false)->after('training_mode');
            $table->string('calibration_method', 40)->nullable()->after('calibration_enabled');
            $table->index(['algorithm_family', 'feature_set_version_id']);
        });

        Schema::table('model_registry', function (Blueprint $table): void {
            $table->string('algorithm_family', 50)->nullable()->after('model_version');
            $table->string('algorithm_name', 80)->nullable()->after('algorithm_family');
            $table->index(['algorithm_family', 'created_at']);
        });

        DB::table('training_runs')->update([
            'algorithm_family' => DB::raw('algorithm'),
            'algorithm_name' => DB::raw('algorithm'),
        ]);

        DB::statement('
            update model_registry
            set algorithm_family = training_runs.algorithm,
                algorithm_name = training_runs.algorithm
            from training_runs
            where training_runs.id = model_registry.training_run_id
        ');
    }

    public function down(): void
    {
        Schema::table('model_registry', function (Blueprint $table): void {
            $table->dropIndex(['algorithm_family', 'created_at']);
            $table->dropColumn(['algorithm_family', 'algorithm_name']);
        });

        Schema::table('training_runs', function (Blueprint $table): void {
            $table->dropIndex(['algorithm_family', 'feature_set_version_id']);
            $table->dropColumn([
                'algorithm_family',
                'algorithm_name',
                'training_mode',
                'calibration_enabled',
                'calibration_method',
            ]);
        });
    }
};
