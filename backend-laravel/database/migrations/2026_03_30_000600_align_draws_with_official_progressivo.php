<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('draws', function (Blueprint $table): void {
            $table->unsignedSmallInteger('official_progressivo_giornaliero')->nullable()->after('draw_time');
            $table->unsignedSmallInteger('max_progressivo_giornaliero')->nullable()->after('official_progressivo_giornaliero');
            $table->json('overtime_numbers_json')->nullable()->after('numbers_sorted_json');
            $table->unsignedSmallInteger('overtime_numbers_count')->nullable()->after('overtime_numbers_json');
            $table->unsignedSmallInteger('special_number')->nullable()->after('overtime_numbers_count');
            $table->unsignedSmallInteger('double_special_number')->nullable()->after('special_number');
            $table->unsignedSmallInteger('gong_number')->nullable()->after('double_special_number');
            $table->boolean('is_special_contest')->default(false)->after('gong_number');
        });

        DB::table('draws')->orderBy('id')->eachById(function (object $draw): void {
            $payload = json_decode((string) ($draw->source_payload_json ?? '{}'), true);
            $officialProgressivo = (int) ($payload['official_progressivo_giornaliero'] ?? $payload['progressivoGiornaliero'] ?? $draw->local_progressive_index ?? 1);
            $overtimeNumbers = array_values(array_map('intval', (array) ($payload['overtime_numbers'] ?? $payload['extra_numbers'] ?? $payload['numeriEstrattiOvertime'] ?? [])));

            DB::table('draws')
                ->where('id', $draw->id)
                ->update([
                    'official_progressivo_giornaliero' => $officialProgressivo,
                    'max_progressivo_giornaliero' => isset($payload['max_progressivo_giornaliero']) ? (int) $payload['max_progressivo_giornaliero'] : (isset($payload['massimoProgressivoGiornaliero']) ? (int) $payload['massimoProgressivoGiornaliero'] : null),
                    'overtime_numbers_json' => $overtimeNumbers === [] ? null : json_encode($overtimeNumbers, JSON_THROW_ON_ERROR),
                    'overtime_numbers_count' => $overtimeNumbers === [] ? null : count($overtimeNumbers),
                    'special_number' => isset($payload['special_number']) ? (int) $payload['special_number'] : (isset($payload['gold_number']) ? (int) $payload['gold_number'] : (isset($payload['numeroSpeciale']) ? (int) $payload['numeroSpeciale'] : null)),
                    'double_special_number' => isset($payload['double_special_number']) ? (int) $payload['double_special_number'] : (isset($payload['double_gold_number']) ? (int) $payload['double_gold_number'] : (isset($payload['doppioNumeroSpeciale']) ? (int) $payload['doppioNumeroSpeciale'] : null)),
                    'gong_number' => isset($payload['gong_number']) ? (int) $payload['gong_number'] : (isset($payload['numeroGongEstratto']) ? (int) $payload['numeroGongEstratto'] : null),
                    'is_special_contest' => (bool) ($payload['is_special_contest'] ?? $payload['concorsoSpeciale'] ?? false),
                ]);
        });

        Schema::table('draws', function (Blueprint $table): void {
            $table->unsignedSmallInteger('official_progressivo_giornaliero')->nullable(false)->change();
            $table->unique(['draw_date', 'official_progressivo_giornaliero'], 'draws_draw_date_official_progressivo_unique');
        });
    }

    public function down(): void
    {
        Schema::table('draws', function (Blueprint $table): void {
            $table->dropUnique('draws_draw_date_official_progressivo_unique');
            $table->dropColumn([
                'official_progressivo_giornaliero',
                'max_progressivo_giornaliero',
                'overtime_numbers_json',
                'overtime_numbers_count',
                'special_number',
                'double_special_number',
                'gong_number',
                'is_special_contest',
            ]);
        });
    }
};
