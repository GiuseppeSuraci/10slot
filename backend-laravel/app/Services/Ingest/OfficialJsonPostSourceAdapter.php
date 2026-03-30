<?php

namespace App\Services\Ingest;

use App\Contracts\SourceAdapterInterface;
use App\DTOs\Ingest\IngestDrawBatchData;
use App\Enums\DataQualityIssueType;
use App\Enums\DataQualitySeverity;
use App\Models\DataSource;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class OfficialJsonPostSourceAdapter implements SourceAdapterInterface
{
    public function __construct(
        private readonly LottoItaliaOgni5JsonParserV1 $parser,
        private readonly ProgressivoDiscoveryService $progressivoDiscoveryService,
        private readonly OfficialJsonSourceHealthProbe $healthProbe,
        private readonly JsonParseFailureRecorder $jsonParseFailureRecorder,
    ) {
    }

    public function parse(array $input): IngestDrawBatchData
    {
        $dataSource = $input['data_source'] ?? null;
        if (! $dataSource instanceof DataSource) {
            throw new RuntimeException('data_source is required for official json post adapter parse');
        }

        return $this->normalizePayload((array) ($input['payload'] ?? []), $dataSource);
    }

    public function fetchRange(DataSource $dataSource, ?string $startTs, ?string $endTs, array $context = []): array
    {
        if (($context['sync_mode'] ?? null) === 'official_incremental_today') {
            return $this->fetchIncrementalToday($dataSource, $context);
        }

        $dateRange = $this->buildDateRange($startTs, $endTs);
        $allDraws = [];
        $warnings = [];
        $progressiviFound = [];
        $scannedRanges = [];
        $sourceSyncRunId = isset($context['source_sync_run_id']) ? (string) $context['source_sync_run_id'] : null;

        foreach ($dateRange as $date) {
            $discovery = $this->progressivoDiscoveryService->discoverForDate(
                $dataSource,
                $date,
                fn (string $currentDate, int $progressivo) => $this->fetchByDateAndProgressivo(
                    $dataSource,
                    $currentDate,
                    $progressivo,
                    $context,
                    $sourceSyncRunId,
                ),
            );

            $warnings = [...$warnings, ...$discovery['warnings']];
            $progressiviFound[$date] = $discovery['valid_progressivi'];
            $scannedRanges[$date] = $discovery['progressivo_scanned_range'];

            foreach ($discovery['draws'] as $draw) {
                if ($this->isWithinRequestedRange((string) $draw['draw_timestamp'], $startTs, $endTs)) {
                    $allDraws[] = $draw;
                }
            }
        }

        $deduplicated = collect($allDraws)
            ->unique(fn (array $draw) => hash('sha256', (string) $draw['draw_timestamp'].'|'.implode(',', (array) $draw['numbers'])))
            ->sortBy('draw_timestamp')
            ->values()
            ->all();

        return [
            'draws' => $deduplicated,
            'meta' => [
                'adapter' => 'official_json_post',
                'reliability_level' => 'semi_official',
                'parser_version' => $this->parser->getVersion(),
                'warnings' => array_values(array_unique(array_filter($warnings))),
                'progressivi_found' => $progressiviFound,
                'progressivo_scanned_range' => $scannedRanges,
                'days_scanned' => $dateRange,
            ],
        ];
    }

    public function fetchLatest(DataSource $dataSource, array $context = []): array
    {
        $today = CarbonImmutable::now('Europe/Rome')->format('Ymd');
        $discovery = $this->progressivoDiscoveryService->discoverForDate(
            $dataSource,
            $today,
            fn (string $currentDate, int $progressivo) => $this->fetchByDateAndProgressivo(
                $dataSource,
                $currentDate,
                $progressivo,
                $context,
                isset($context['source_sync_run_id']) ? (string) $context['source_sync_run_id'] : null,
            ),
        );

        $latestDraw = collect($discovery['draws'])->sortBy('draw_timestamp')->last();

        return [
            'draws' => $latestDraw ? [$latestDraw] : [],
            'meta' => [
                'adapter' => 'official_json_post',
                'parser_version' => $this->parser->getVersion(),
                'valid_progressivi' => $discovery['valid_progressivi'],
                'warnings' => $discovery['warnings'],
            ],
        ];
    }

    public function validateAvailability(DataSource $dataSource): array
    {
        return $this->healthProbe->probe(
            $dataSource,
            fn (string $date, int $progressivo) => $this->fetchByDateAndProgressivo($dataSource, $date, $progressivo),
        );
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
            'versioned_parser' => true,
            'supports_progressivo_discovery' => true,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function fetchByDateAndProgressivo(
        DataSource $dataSource,
        string $date,
        int $progressivo,
        array $context = [],
        ?string $sourceSyncRunId = null,
    ): array {
        $response = $this->sendJsonPostRequest($dataSource, $date, $progressivo);

        if (! $response->successful()) {
            $resultType = $response->status() >= 500 ? 'invalid_progressivo' : 'unavailable';
            $warning = sprintf('HTTP %d for date %s progressivo %d', $response->status(), $date, $progressivo);

            return [
                'result_type' => $resultType,
                'warning' => $warning,
                'http_status' => $response->status(),
                'parser_version' => $this->parser->getVersion(),
                'compatibility_score' => 0.0,
                'warnings' => [$warning],
                'response_preview' => $this->buildResponsePreview($response->body(), $context),
            ];
        }

        $body = $response->body();
        $compatibilityScore = $this->parser->detectCompatibility($body);

        if ($compatibilityScore < 0.5) {
            $this->jsonParseFailureRecorder->record(
                $dataSource,
                $sourceSyncRunId,
                DataQualityIssueType::FormatChanged,
                DataQualitySeverity::Critical,
                sprintf('Observed JSON POST payload format changed for %s progressivo %d.', $date, $progressivo),
                null,
                sprintf('%s:%d:format_changed', $date, $progressivo),
                $this->buildResponsePreview($body, $context),
            );

            return [
                'result_type' => 'format_changed',
                'warning' => 'JSON payload format changed.',
                'http_status' => $response->status(),
                'parser_version' => $this->parser->getVersion(),
                'compatibility_score' => $compatibilityScore,
                'warnings' => ['JSON payload format changed.'],
            ];
        }

        if ($this->parser->isEmptyResponse($body)) {
            return [
                'result_type' => 'empty',
                'http_status' => $response->status(),
                'parser_version' => $this->parser->getVersion(),
                'compatibility_score' => $compatibilityScore,
                'warnings' => [],
                'response_preview' => $this->buildResponsePreview($body, $context),
            ];
        }

        try {
            $parsed = $this->parser->parseResponse($body);
        } catch (\Throwable $throwable) {
            $this->jsonParseFailureRecorder->record(
                $dataSource,
                $sourceSyncRunId,
                DataQualityIssueType::ParseFailure,
                DataQualitySeverity::Critical,
                sprintf('JSON parse failure for %s progressivo %d: %s', $date, $progressivo, $throwable->getMessage()),
                null,
                sprintf('%s:%d:parse_failure', $date, $progressivo),
                $this->buildResponsePreview($body, $context),
            );

            return [
                'result_type' => 'parse_error',
                'warning' => $throwable->getMessage(),
                'http_status' => $response->status(),
                'parser_version' => $this->parser->getVersion(),
                'compatibility_score' => $compatibilityScore,
                'warnings' => [$throwable->getMessage()],
            ];
        }

        return [
            'result_type' => 'valid',
            'draw' => $parsed['draw'],
            'http_status' => $response->status(),
            'parser_version' => $this->parser->getVersion(),
            'compatibility_score' => $parsed['compatibility_score'] ?? $compatibilityScore,
            'warnings' => $parsed['warnings'] ?? [],
        ];
    }

    private function sendJsonPostRequest(DataSource $dataSource, string $date, int $progressivo): Response
    {
        $config = $dataSource->parse_config ?? [];
        $headers = array_merge([
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
            'User-Agent' => 'TenLotto5MQuantEngine/1.0',
        ], (array) ($config['headers'] ?? []));

        return Http::timeout((int) ($config['timeout_seconds'] ?? 15))
            ->retry((int) ($config['retry_attempts'] ?? 3), (int) ($config['retry_backoff_ms'] ?? 500))
            ->withHeaders($headers)
            ->post(
                (string) ($dataSource->base_url ?: $config['base_url'] ?? ''),
                [
                    'data' => CarbonImmutable::parse($date, 'Europe/Rome')->format((string) ($config['date_format'] ?? 'Ymd')),
                    'progressivoGiornaliero' => $progressivo,
                ],
            );
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    private function fetchIncrementalToday(DataSource $dataSource, array $context): array
    {
        $config = $dataSource->parse_config ?? [];
        $searchedDate = (string) ($context['searched_date'] ?? CarbonImmutable::now('Europe/Rome')->toDateString());
        $dateForPayload = CarbonImmutable::parse($searchedDate, 'Europe/Rome')->format('Ymd');
        $progressivoMin = max(1, (int) ($config['progressivo_min'] ?? 1));
        $progressivoMax = min(288, (int) ($config['progressivo_max'] ?? 288));
        $maxPerRun = min(288, max(1, (int) ($config['max_progressivi_per_run'] ?? 24)));
        $stopAfterConsecutiveEmpty = max(1, (int) ($config['stop_after_consecutive_empty'] ?? 3));
        $initialOfficialProgressivo = max($progressivoMin, (int) ($context['initial_official_progressivo'] ?? $progressivoMin));
        $sourceSyncRunId = isset($context['source_sync_run_id']) ? (string) $context['source_sync_run_id'] : null;

        $draws = [];
        $warnings = [];
        $successful = [];
        $empty = [];
        $consecutiveEmpty = 0;
        $attempted = $initialOfficialProgressivo - 1;
        $stopReason = 'max_progressivo_reached';

        for ($progressivo = $initialOfficialProgressivo; $progressivo <= $progressivoMax; $progressivo++) {
            if (($progressivo - $initialOfficialProgressivo) >= $maxPerRun) {
                $stopReason = 'max_per_run_reached';
                break;
            }

            $attempted = $progressivo;
            $result = $this->fetchByDateAndProgressivo($dataSource, $dateForPayload, $progressivo, $context, $sourceSyncRunId);
            $resultType = (string) ($result['result_type'] ?? 'unknown');

            if ($resultType === 'valid') {
                $draws[] = $result['draw'];
                $successful[] = $progressivo;
                $consecutiveEmpty = 0;
                continue;
            }

            if (in_array($resultType, ['empty', 'invalid_progressivo'], true)) {
                $empty[] = $progressivo;
                $consecutiveEmpty++;
                if ($consecutiveEmpty >= $stopAfterConsecutiveEmpty) {
                    $stopReason = $successful === [] ? 'no_new_draw' : 'max_empty_reached';
                    break;
                }
                continue;
            }

            $warnings[] = (string) ($result['warning'] ?? sprintf('Unexpected result for official progressivo %d', $progressivo));
            $stopReason = 'error';
            break;
        }

        if ($attempted >= $progressivoMax) {
            $stopReason = 'max_progressivo_reached';
        }

        return [
            'draws' => $draws,
            'meta' => [
                'adapter' => 'official_json_post',
                'reliability_level' => 'semi_official',
                'parser_version' => $this->parser->getVersion(),
                'searched_date' => CarbonImmutable::parse($searchedDate, 'Europe/Rome')->toDateString(),
                'initial_official_progressivo' => $initialOfficialProgressivo,
                'final_official_progressivo_attempted' => $attempted,
                'successful_official_progressivi' => $successful,
                'empty_official_progressivi' => $empty,
                'duplicate_official_progressivi' => [],
                'stop_reason' => $stopReason,
                'warnings' => array_values(array_unique($warnings)),
                'progressivo_scanned_range' => [$initialOfficialProgressivo, $attempted],
            ],
        ];
    }

    /**
     * @return array<int, string>
     */
    private function buildDateRange(?string $startTs, ?string $endTs): array
    {
        $start = $startTs ? CarbonImmutable::parse($startTs)->setTimezone('Europe/Rome')->startOfDay() : CarbonImmutable::now('Europe/Rome')->startOfDay();
        $end = $endTs ? CarbonImmutable::parse($endTs)->setTimezone('Europe/Rome')->startOfDay() : CarbonImmutable::now('Europe/Rome')->startOfDay();

        $dates = [];
        for ($cursor = $start; $cursor->lte($end); $cursor = $cursor->addDay()) {
            $dates[] = $cursor->format('Ymd');
        }

        return $dates;
    }

    private function isWithinRequestedRange(string $drawTimestamp, ?string $startTs, ?string $endTs): bool
    {
        $timestamp = CarbonImmutable::parse($drawTimestamp);

        if ($startTs !== null && $timestamp->lt(CarbonImmutable::parse($startTs))) {
            return false;
        }

        if ($endTs !== null && $timestamp->gt(CarbonImmutable::parse($endTs))) {
            return false;
        }

        return true;
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    private function buildResponsePreview(string $body, array $context = []): array
    {
        $preview = [
            'response_signature' => hash('sha256', $body),
            'response_preview' => mb_substr($body, 0, 500),
        ];

        if (($context['store_response_debug'] ?? false) === true) {
            $preview['response_body'] = mb_substr($body, 0, 2000);
        }

        return $preview;
    }
}
