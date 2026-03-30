<?php

namespace App\Services\Ingest\Importers;

use App\Contracts\SourceAdapterInterface;
use App\DTOs\Ingest\IngestDrawBatchData;
use App\Models\DataSource;

class LocalJsonImporter implements SourceAdapterInterface
{
    public function parse(array $input): IngestDrawBatchData
    {
        $payload = $input['payload'] ?? [];
        $payload['meta'] = $input['meta'] ?? [];

        return IngestDrawBatchData::fromArray($payload);
    }

    public function fetchRange(DataSource $dataSource, ?string $startTs, ?string $endTs, array $context = []): array
    {
        return [
            'payload' => [
                'source_code' => $dataSource->code,
                'draws' => $context['draws'] ?? [],
            ],
            'meta' => [
                'adapter' => 'local_json',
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
            'parser_version' => 'local_json_passthrough',
            'compatibility_score' => 1.0,
            'warnings' => ['Progressivo discovery is not supported for local_json sources.'],
        ];
    }

    public function validateAvailability(DataSource $dataSource): array
    {
        return [
            'status' => 'healthy',
            'latency_ms' => 0,
            'details' => [
                'adapter' => 'local_json',
                'source_code' => $dataSource->code,
                'capabilities' => $this->getSourceCapabilities(),
            ],
        ];
    }

    public function normalizePayload(array $rawPayload, DataSource $dataSource): IngestDrawBatchData
    {
        return IngestDrawBatchData::fromArray([
            'source_code' => $dataSource->code,
            'draws' => $rawPayload['draws'] ?? [],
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
