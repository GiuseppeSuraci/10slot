<?php

namespace App\Services\Ingest;

use App\Models\DataSource;

class ProgressivoDiscoveryService
{
    /**
     * @param  callable(string,int):array<string,mixed>  $resolver
     * @return array<string, mixed>
     */
    public function discoverForDate(DataSource $dataSource, string $date, callable $resolver): array
    {
        $config = $dataSource->parse_config ?? [];
        $progressivoMin = (int) ($config['progressivo_min'] ?? 1);
        $progressivoMax = min(288, (int) ($config['progressivo_max'] ?? 288));
        $stopAfterConsecutiveEmpty = (int) ($config['stop_after_consecutive_empty'] ?? 3);

        $draws = [];
        $validProgressivi = [];
        $warnings = [];
        $scanned = 0;
        $consecutiveEmpty = 0;
        $lastValidProgressivo = null;
        $stopReason = 'progressivo_max_reached';

        for ($progressivo = $progressivoMin; $progressivo <= $progressivoMax; $progressivo++) {
            $scanned++;
            $result = $resolver($date, $progressivo);
            $resultType = (string) ($result['result_type'] ?? 'unknown');

            if ($resultType === 'valid') {
                $consecutiveEmpty = 0;
                $lastValidProgressivo = $progressivo;
                $validProgressivi[] = $progressivo;
                $draws[] = $result['draw'];
                continue;
            }

            if (in_array($resultType, ['empty', 'invalid_progressivo'], true)) {
                $consecutiveEmpty++;
                if ($lastValidProgressivo === null && $progressivo > $progressivoMin + 20) {
                    $stopReason = 'no_valid_progressivi_found';
                    break;
                }

                if ($lastValidProgressivo !== null && $consecutiveEmpty >= $stopAfterConsecutiveEmpty) {
                    $stopReason = 'consecutive_empty_threshold_reached';
                    break;
                }

                continue;
            }

            $warnings[] = (string) ($result['warning'] ?? sprintf('Unexpected result type for progressivo %d', $progressivo));

            if (in_array($resultType, ['format_changed', 'parse_error'], true)) {
                $stopReason = $resultType;
                break;
            }
        }

        usort($draws, static fn (array $left, array $right) => strcmp((string) $left['draw_timestamp'], (string) $right['draw_timestamp']));

        return [
            'date' => $date,
            'draws' => $draws,
            'valid_progressivi' => $validProgressivi,
            'scanned_progressivi' => $scanned,
            'stop_reason' => $stopReason,
            'warnings' => $warnings,
            'progressivo_scanned_range' => [$progressivoMin, min($progressivoMax, $progressivoMin + $scanned - 1)],
            'consecutive_empty_count' => $consecutiveEmpty,
        ];
    }
}
