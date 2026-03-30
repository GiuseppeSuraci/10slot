<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('policy_rules')) {
            return;
        }

        Schema::create('policy_rules', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('policy_group', 60);
            $table->string('policy_key', 80);
            $table->jsonb('policy_value');
            $table->string('value_type', 30);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['policy_group', 'policy_key']);
            $table->index('policy_group');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('policy_rules');
    }
};
