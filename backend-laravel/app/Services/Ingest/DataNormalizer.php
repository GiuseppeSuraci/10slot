<?php

namespace App\Services\Ingest;

use App\DTOs\Ingest\IngestDrawItemData;
use Carbon\CarbonImmutable;
use Throwable;

class DataNormalizer
{
    /**
     * @param  array<string, mixed>  $item
     */
    public function normalize(array $item, string $defaultSourceName): IngestDrawItemData
    {
        $drawTimestamp = (string) ($item['draw_timestamp'] ?? $item['draw_ts'] ?? $item['timestamp'] ?? '');
        $numbers = array_values(array_map('intval', $item['numbers'] ?? []));
        sort($numbers);
        $sourcePayload = (array) ($item['source_payload'] ?? $item);

        $normalizedTimestamp = $drawTimestamp;
        try {
            $normalizedTimestamp = CarbonImmutable::parse($drawTimestamp)->toIso8601String();
        } catch (Throwable) {
            // Keep the raw value so validation can report a structured error instead of crashing.
        }

        $checksum = hash('sha256', json_encode([
            'draw_ts' => $normalizedTimestamp,
            'official_progressivo_giornaliero' => $item['official_progressivo_giornaliero'] ?? $sourcePayload['official_progressivo_giornaliero'] ?? $sourcePayload['progressivoGiornaliero'] ?? null,
            'numeriEstratti' => $numbers,
            'numeriEstrattiOvertime' => $sourcePayload['overtime_numbers'] ?? $sourcePayload['extra_numbers'] ?? $sourcePayload['numeriEstrattiOvertime'] ?? [],
            'numeroSpeciale' => $sourcePayload['special_number'] ?? $sourcePayload['gold_number'] ?? $sourcePayload['numeroSpeciale'] ?? null,
            'doppioNumeroSpeciale' => $sourcePayload['double_special_number'] ?? $sourcePayload['double_gold_number'] ?? $sourcePayload['doppioNumeroSpeciale'] ?? null,
            'numeroGongEstratto' => $sourcePayload['gong_number'] ?? $sourcePayload['numeroGongEstratto'] ?? null,
            'concorsoSpeciale' => $sourcePayload['is_special_contest'] ?? $sourcePayload['concorsoSpeciale'] ?? false,
        ], JSON_THROW_ON_ERROR));

        return new IngestDrawItemData(
            drawTimestamp: $normalizedTimestamp,
            numbers: $numbers,
            sourcePayload: $sourcePayload,
            sourceName: (string) ($item['source_name'] ?? $defaultSourceName),
            rowChecksum: $checksum,
        );
    }
}
