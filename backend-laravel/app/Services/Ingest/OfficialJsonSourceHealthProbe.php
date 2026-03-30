<?php

namespace App\Services\Ingest;

use App\Enums\DataSourceHealthStatus;
use App\Models\DataSource;
use Carbon\CarbonImmutable;

class OfficialJsonSourceHealthProbe
{
    /**
     * @param  callable(string,int):array<string,mixed>  $fetcher
     * @return array<string, mixed>
     */
    public function probe(DataSource $dataSource, callable $fetcher): array
    {
        $date = CarbonImmutable::now('Europe/Rome')->format('Ymd');
        $startedAt = microtime(true);
        $result = null;
        $sampleProgressivi = [];
        $warnings = [];

        foreach ([1, 5, 10, 20, 26, 30] as $progressivo) {
            $candidate = $fetcher($date, $progressivo);
            $warnings = [...$warnings, ...(array) ($candidate['warnings'] ?? [])];

            if (($candidate['result_type'] ?? null) === 'valid') {
                $result = $candidate;
                $sampleProgressivi[] = $progressivo;
                break;
            }

            if (in_array($candidate['result_type'] ?? null, ['parse_error', 'format_changed'], true)) {
                $result = $candidate;
                break;
            }

            $result ??= $candidate;
        }

        $latencyMs = (int) round((microtime(true) - $startedAt) * 1000);

        $status = match ($result['result_type'] ?? 'unknown') {
            'valid' => DataSourceHealthStatus::Online->value,
            'empty', 'invalid_progressivo' => DataSourceHealthStatus::Degraded->value,
            'parse_error' => DataSourceHealthStatus::ParseError->value,
            'format_changed' => DataSourceHealthStatus::FormatChanged->value,
            default => DataSourceHealthStatus::Unavailable->value,
        };

        return [
            'status' => $status,
            'latency_ms' => $latencyMs,
            'details' => [
                'adapter' => 'official_json_post',
                'reliability_level' => 'semi_official',
                'parser_version' => $result['parser_version'] ?? ($dataSource->parse_config['parser_strategy'] ?? null),
                'compatibility_score' => $result['compatibility_score'] ?? 0.0,
                'preview_count' => ($result['result_type'] ?? null) === 'valid' ? 1 : 0,
                'last_valid_draw_count_preview' => ($result['result_type'] ?? null) === 'valid' ? 1 : 0,
                'warnings' => array_values(array_unique([...$warnings, ...((array) ($result['warnings'] ?? []))])),
                'sample_progressivi_found' => $sampleProgressivi,
            ],
        ];
    }
}
