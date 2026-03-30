<?php

namespace App\Services\Ingest;

use App\Contracts\SourceAdapterInterface;
use App\DTOs\Ingest\IngestDrawBatchData;
use App\Models\DataSource;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class OfficialSourceAdapter implements SourceAdapterInterface
{
    public function parse(array $input): IngestDrawBatchData
    {
        $dataSource = $input['data_source'] ?? null;
        if (! $dataSource instanceof DataSource) {
            throw new RuntimeException('data_source is required for official adapter parse');
        }

        return $this->normalizePayload((array) ($input['payload'] ?? []), $dataSource);
    }

    public function fetchRange(DataSource $dataSource, ?string $startTs, ?string $endTs, array $context = []): array
    {
        $config = $dataSource->parse_config ?? [];
        $endpoint = rtrim((string) $dataSource->base_url, '/').'/'.ltrim((string) ($config['range_path'] ?? 'draws'), '/');
        $timeout = (int) ($config['timeout_seconds'] ?? 10);
        $retries = (int) ($config['retry_times'] ?? 2);

        $response = Http::timeout($timeout)
            ->retry($retries, 300)
            ->withHeaders($this->buildHeaders($dataSource))
            ->get($endpoint, array_filter([
                'start_ts' => $startTs,
                'end_ts' => $endTs,
            ], static fn ($value) => $value !== null));

        if (! $response->successful()) {
            throw new RuntimeException('official source fetchRange failed with status '.$response->status());
        }

        return (array) $response->json();
    }

    public function fetchLatest(DataSource $dataSource, array $context = []): array
    {
        $config = $dataSource->parse_config ?? [];
        $endpoint = rtrim((string) $dataSource->base_url, '/').'/'.ltrim((string) ($config['latest_path'] ?? 'draws/latest'), '/');
        $timeout = (int) ($config['timeout_seconds'] ?? 10);
        $retries = (int) ($config['retry_times'] ?? 2);

        $response = Http::timeout($timeout)
            ->retry($retries, 300)
            ->withHeaders($this->buildHeaders($dataSource))
            ->get($endpoint);

        if (! $response->successful()) {
            throw new RuntimeException('official source fetchLatest failed with status '.$response->status());
        }

        return (array) $response->json();
    }

    public function fetchByDateAndProgressivo(DataSource $dataSource, string $date, int $progressivo, array $context = []): array
    {
        return [
            'result_type' => 'empty',
            'parser_version' => (string) ($dataSource->parse_config['strategy'] ?? 'json_draws_v1'),
            'compatibility_score' => 1.0,
            'warnings' => ['Progressivo discovery is not supported for official_http_json adapter.'],
        ];
    }

    public function validateAvailability(DataSource $dataSource): array
    {
        $config = $dataSource->parse_config ?? [];
        $endpoint = rtrim((string) $dataSource->base_url, '/').'/'.ltrim((string) ($config['health_path'] ?? 'health'), '/');
        $timeout = (int) ($config['timeout_seconds'] ?? 10);
        $startedAt = microtime(true);

        $response = Http::timeout($timeout)
            ->retry(1, 200)
            ->withHeaders($this->buildHeaders($dataSource))
            ->get($endpoint);

        $latency = (int) round((microtime(true) - $startedAt) * 1000);

        return [
            'status' => $response->successful() ? 'healthy' : 'unavailable',
            'latency_ms' => $latency,
            'details' => [
                'http_status' => $response->status(),
                'body' => $response->json(),
                'capabilities' => $this->getSourceCapabilities(),
            ],
        ];
    }

    public function normalizePayload(array $rawPayload, DataSource $dataSource): IngestDrawBatchData
    {
        $config = $dataSource->parse_config ?? [];
        $strategy = (string) ($config['strategy'] ?? 'json_draws_v1');

        $draws = match ($strategy) {
            'json_draws_v1' => $this->normalizeJsonDrawsV1($rawPayload),
            default => throw new RuntimeException('Unsupported official parsing strategy: '.$strategy),
        };

        return IngestDrawBatchData::fromArray([
            'source_code' => $dataSource->code,
            'draws' => $draws,
            'meta' => [
                'adapter' => 'official',
                'strategy' => $strategy,
            ],
        ]);
    }

    public function getSourceCapabilities(): array
    {
        return [
            'supports_historical_backfill' => true,
            'supports_incremental_sync' => true,
            'supports_latest_probe' => true,
            'supports_gap_backfill' => true,
            'versioned_parser' => true,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function normalizeJsonDrawsV1(array $rawPayload): array
    {
        $items = $rawPayload['draws'] ?? $rawPayload['items'] ?? null;
        if (! is_array($items)) {
            throw new RuntimeException('Official source payload is empty or malformed');
        }

        if ($items === []) {
            return [];
        }

        return array_map(function (array $item): array {
            return [
                'draw_timestamp' => $item['draw_timestamp'] ?? $item['draw_ts'] ?? $item['timestamp'] ?? null,
                'numbers' => array_values(array_map('intval', (array) ($item['numbers'] ?? []))),
                'source_payload' => $item,
                'source_name' => (string) ($item['source_name'] ?? 'official_source'),
            ];
        }, $items);
    }

    /**
     * @return array<string, string>
     */
    private function buildHeaders(DataSource $dataSource): array
    {
        $auth = $dataSource->auth_config ?? [];
        $headers = ['Accept' => 'application/json'];

        if (($auth['type'] ?? null) === 'bearer' && ! empty($auth['token'])) {
            $headers['Authorization'] = 'Bearer '.$auth['token'];
        }

        return $headers;
    }
}
