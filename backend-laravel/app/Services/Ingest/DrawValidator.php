<?php

namespace App\Services\Ingest;

use App\DTOs\Ingest\IngestDrawItemData;
use Carbon\CarbonImmutable;
use Throwable;

class DrawValidator
{
    /**
     * @return array<int, string>
     */
    public function validate(IngestDrawItemData $item): array
    {
        $errors = [];

        try {
            CarbonImmutable::parse($item->drawTimestamp);
        } catch (Throwable) {
            $errors[] = 'draw_timestamp is invalid';
        }

        if (count($item->numbers) !== 20) {
            $errors[] = 'numbers must contain exactly 20 items';
        }

        foreach ($item->numbers as $number) {
            if ($number < 1 || $number > 90) {
                $errors[] = 'numbers must be between 1 and 90';
                break;
            }
        }

        if (count(array_unique($item->numbers)) !== count($item->numbers)) {
            $errors[] = 'numbers must be unique';
        }

        $payload = $item->sourcePayload;
        $officialProgressivo = $payload['official_progressivo_giornaliero'] ?? $payload['progressivoGiornaliero'] ?? null;
        if (! is_numeric($officialProgressivo) || (int) $officialProgressivo < 1 || (int) $officialProgressivo > 288) {
            $errors[] = 'official_progressivo_giornaliero must be between 1 and 288';
        }

        $overtimeNumbers = array_values(array_map('intval', (array) ($payload['overtime_numbers'] ?? $payload['extra_numbers'] ?? $payload['numeriEstrattiOvertime'] ?? [])));
        if ($overtimeNumbers !== []) {
            if (count($overtimeNumbers) !== 15) {
                $errors[] = 'overtime_numbers must contain exactly 15 items';
            }

            foreach ($overtimeNumbers as $number) {
                if ($number < 1 || $number > 90) {
                    $errors[] = 'overtime_numbers must be between 1 and 90';
                    break;
                }
            }

            if (count(array_unique($overtimeNumbers)) !== count($overtimeNumbers)) {
                $errors[] = 'overtime_numbers must be unique';
            }
        }

        foreach ([
            'special_number' => $payload['special_number'] ?? $payload['gold_number'] ?? $payload['numeroSpeciale'] ?? null,
            'double_special_number' => $payload['double_special_number'] ?? $payload['double_gold_number'] ?? $payload['doppioNumeroSpeciale'] ?? null,
            'gong_number' => $payload['gong_number'] ?? $payload['numeroGongEstratto'] ?? null,
        ] as $field => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            if (! is_numeric($value) || (int) $value < 1 || (int) $value > 90) {
                $errors[] = sprintf('%s must be between 1 and 90', $field);
            }
        }

        return $errors;
    }
}
