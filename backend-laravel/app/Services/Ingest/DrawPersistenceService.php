<?php

namespace App\Services\Ingest;

use App\DTOs\Ingest\IngestDrawItemData;
use App\Enums\IngestStatus;
use App\Enums\ValidationStatus;
use App\Models\DataSource;
use App\Models\Draw;
use App\Models\IngestRun;
use App\Repositories\DrawRepository;
use App\Services\AuditLogService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class DrawPersistenceService
{
    public function __construct(
        private readonly DrawRepository $drawRepository,
        private readonly AuditLogService $auditLogService,
    ) {
    }

    /**
     * @param  array<int, string>  $errors
     * @return array{inserted:int,duplicates:int,rejected:int}
     */
    public function persist(IngestRun $ingestRun, DataSource $dataSource, IngestDrawItemData $item, array $errors): array
    {
        if ($errors !== []) {
            return ['inserted' => 0, 'duplicates' => 0, 'rejected' => 1];
        }

        $payload = $item->sourcePayload;
        $drawDate = CarbonImmutable::parse($item->drawTimestamp)->toDateString();
        $officialProgressivo = isset($payload['official_progressivo_giornaliero']) ? (int) $payload['official_progressivo_giornaliero'] : (isset($payload['progressivoGiornaliero']) ? (int) $payload['progressivoGiornaliero'] : null);
        $existing = $this->drawRepository->findByTimestampOrChecksumOrOfficialProgressivo($item->drawTimestamp, $item->rowChecksum, $drawDate, $officialProgressivo);
        if ($existing !== null) {
            return ['inserted' => 0, 'duplicates' => 1, 'rejected' => 0];
        }

        DB::transaction(function () use ($item, $ingestRun, $dataSource): void {
            $drawAt = CarbonImmutable::parse($item->drawTimestamp);
            $payload = $item->sourcePayload;
            $overtimeNumbers = array_values(array_map('intval', (array) ($payload['overtime_numbers'] ?? $payload['extra_numbers'] ?? $payload['numeriEstrattiOvertime'] ?? [])));

            /** @var Draw $draw */
            $draw = Draw::query()->create([
                'ingest_run_id' => $ingestRun->id,
                'data_source_id' => $dataSource->id,
                'draw_ts' => $drawAt,
                'draw_date' => $drawAt->toDateString(),
                'draw_time' => $drawAt->format('H:i:s'),
                'official_progressivo_giornaliero' => (int) ($payload['official_progressivo_giornaliero'] ?? $payload['progressivoGiornaliero'] ?? 0),
                'max_progressivo_giornaliero' => $payload['max_progressivo_giornaliero'] ?? $payload['massimoProgressivoGiornaliero'] ?? null,
                'local_progressive_index' => $this->drawRepository->maxLocalProgressiveIndex() + 1,
                'numbers_json' => $item->numbers,
                'numbers_sorted_json' => $item->numbers,
                'overtime_numbers_json' => $overtimeNumbers === [] ? null : $overtimeNumbers,
                'overtime_numbers_count' => $overtimeNumbers === [] ? null : count($overtimeNumbers),
                'numbers_count' => count($item->numbers),
                'special_number' => $payload['special_number'] ?? $payload['gold_number'] ?? $payload['numeroSpeciale'] ?? null,
                'double_special_number' => $payload['double_special_number'] ?? $payload['double_gold_number'] ?? $payload['doppioNumeroSpeciale'] ?? null,
                'gong_number' => $payload['gong_number'] ?? $payload['numeroGongEstratto'] ?? null,
                'is_special_contest' => (bool) ($payload['is_special_contest'] ?? $payload['concorsoSpeciale'] ?? false),
                'row_checksum' => $item->rowChecksum,
                'source_name' => $item->sourceName,
                'source_payload_json' => $item->sourcePayload,
                'ingest_status' => IngestStatus::Completed->value,
                'validation_status' => ValidationStatus::Valid->value,
                'is_valid' => true,
            ]);

            foreach ($item->numbers as $index => $number) {
                $draw->numbers()->create([
                    'number_group' => 'main',
                    'number' => $number,
                    'position' => $index + 1,
                    'is_sorted' => true,
                    'created_at' => now(),
                ]);
            }

            foreach ($overtimeNumbers as $index => $number) {
                $draw->numbers()->create([
                    'number_group' => 'overtime',
                    'number' => $number,
                    'position' => $index + 1,
                    'is_sorted' => true,
                    'created_at' => now(),
                ]);
            }

            $this->auditLogService->log(
                action: 'draw.ingested',
                entityType: 'draw',
                entityId: (string) $draw->id,
                after: $draw->toArray(),
                context: ['ingest_run_id' => $ingestRun->id],
            );
        });

        return ['inserted' => 1, 'duplicates' => 0, 'rejected' => 0];
    }
}
