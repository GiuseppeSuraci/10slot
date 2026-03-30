<?php

namespace App\Services\Ingest\Importers;

use App\Contracts\SourceAdapterInterface;
use App\DTOs\Ingest\IngestDrawBatchData;
use App\Models\DataSource;
use RuntimeException;

class LocalCsvImporter implements SourceAdapterInterface
{
    public function parse(array $input): IngestDrawBatchData
    {
        $payload = $input['payload'] ?? [];
        $sourceCode = (string) ($payload['source_code'] ?? 'local_demo_csv');
        $csvContent = (string) ($payload['csv_content'] ?? '');

        if ($csvContent === '') {
            throw new RuntimeException('csv_content is required');
        }

        $lines = preg_split('/\r\n|\r|\n/', trim($csvContent)) ?: [];
        $header = str_getcsv((string) array_shift($lines));
        $draws = [];

        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }

            $row = array_combine($header, str_getcsv($line));
            $numbers = array_map('intval', explode('|', (string) ($row['numbers'] ?? '')));

            $draws[] = [
                'draw_timestamp' => $row['draw_timestamp'] ?? null,
                'numbers' => $numbers,
                'source_payload' => $row ?: [],
                'source_name' => $row['source_name'] ?? 'local_csv',
            ];
        }

        return IngestDrawBatchData::fromArray([
            'source_code' => $sourceCode,
            'draws' => $draws,
            'meta' => $input['meta'] ?? [],
        ]);
    }

    public function fetchRange(DataSource $dataSource, ?string $startTs, ?string $endTs, array $context = []): array
    {
        return [
            'payload' => [
                'source_code' => $dataSource->code,
                'csv_content' => (string) ($context['csv_content'] ?? ''),
            ],
            'meta' => [
                'adapter' => 'local_csv',
                'requested_start_ts' => $startTs,
                'requested_end_ts' => $endTs,
            ],
        ];
    }

    public function fetchLatest(DataSource $dataSource, array $context = []): array
    {
        return $this->fetchRange($dataSource, null, null, $context);
    }

    public function fetchByDateAndProgressivo(DataSource $dataSource, string $date, int $progressivo, array $context = []): array
    {
        return [
            'result_type' => 'empty',
            'parser_version' => 'local_csv_passthrough',
            'compatibility_score' => 1.0,
            'warnings' => ['Progressivo discovery is not supported for local_csv sources.'],
        ];
    }

    public function validateAvailability(DataSource $dataSource): array
    {
        return [
            'status' => 'healthy',
            'latency_ms' => 0,
            'details' => [
                'adapter' => 'local_csv',
                'source_code' => $dataSource->code,
                'capabilities' => $this->getSourceCapabilities(),
            ],
        ];
    }

    public function normalizePayload(array $rawPayload, DataSource $dataSource): IngestDrawBatchData
    {
        return $this->parse([
            'payload' => [
                'source_code' => $dataSource->code,
                'csv_content' => (string) ($rawPayload['csv_content'] ?? ''),
            ],
            'meta' => $rawPayload['meta'] ?? [],
        ]);
    }

    public function getSourceCapabilities(): array
    {
        return [
            'supports_historical_backfill' => true,
            'supports_incremental_sync' => true,
            'supports_latest_probe' => true,
            'supports_gap_backfill' => true,
        ];
    }
}
