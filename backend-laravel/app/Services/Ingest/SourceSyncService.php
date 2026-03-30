<?php

namespace App\Services\Ingest;

use App\DTOs\Ingest\IngestDrawBatchData;
use App\Enums\SourceSyncStatus;
use App\Enums\SyncScopeType;
use App\Enums\SyncType;
use App\Models\DataSource;
use App\Models\SourceSyncCheckpoint;
use App\Models\SourceSyncRun;
use App\Repositories\DataSourceRepository;
use App\Repositories\DataSourceHealthCheckRepository;
use App\Repositories\DataQualityIssueRepository;
use App\Repositories\DrawRepository;
use App\Repositories\SourceGapReportRepository;
use App\Repositories\SourceSyncCheckpointRepository;
use App\Repositories\SourceSyncRunRepository;
use App\Services\AuditLogService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use RuntimeException;

class SourceSyncService
{
    public function __construct(
        private readonly DataSourceRepository $dataSourceRepository,
        private readonly SourceAdapterRegistry $sourceAdapterRegistry,
        private readonly IngestRunService $ingestRunService,
        private readonly DataNormalizer $dataNormalizer,
        private readonly DrawValidator $drawValidator,
        private readonly DrawPersistenceService $drawPersistenceService,
        private readonly DataQualityService $dataQualityService,
        private readonly AuditLogService $auditLogService,
        private readonly SourceSyncRunRepository $sourceSyncRunRepository,
        private readonly SourceSyncCheckpointRepository $sourceSyncCheckpointRepository,
        private readonly DataQualityIssueRepository $dataQualityIssueRepository,
        private readonly DataSourceHealthCheckRepository $dataSourceHealthCheckRepository,
        private readonly SourceGapReportRepository $sourceGapReportRepository,
        private readonly DrawRepository $drawRepository,
    ) {
    }

    /**
     * @param  array<string, mixed>  $meta
     * @return array<string, mixed>
     */
    public function incremental(int $dataSourceId, bool $force = false, array $meta = []): array
    {
        $dataSource = $this->dataSourceRepository->findByIdOrFail($dataSourceId);
        $todayRome = CarbonImmutable::now('Europe/Rome')->toDateString();
        $startTs = CarbonImmutable::parse($todayRome, 'Europe/Rome')->startOfDay()->toIso8601String();
        $endTs = CarbonImmutable::now('Europe/Rome')->startOfMinute()->toIso8601String();

        $config = $dataSource->parse_config ?? [];
        $progressivoMin = max(1, (int) ($config['progressivo_min'] ?? 1));
        $latestOfficialProgressivo = $force
            ? null
            : $this->drawRepository->latestOfficialProgressivoForDate($dataSourceId, $todayRome);
        $initialOfficialProgressivo = $latestOfficialProgressivo !== null
            ? ($latestOfficialProgressivo + 1)
            : $progressivoMin;

        return $this->runSync(
            dataSource: $dataSource,
            syncType: SyncType::IncrementalSync,
            syncScope: SyncScopeType::Incremental,
            requestedStartTs: $startTs,
            requestedEndTs: $endTs,
            meta: array_merge($meta, [
                'sync_mode' => $dataSource->source_type === 'official_web_json' ? 'official_incremental_today' : 'default_incremental',
                'searched_date' => $todayRome,
                'initial_official_progressivo' => $initialOfficialProgressivo,
            ]),
        );
    }

    /**
     * @param  array<string, mixed>  $meta
     * @return array<string, mixed>
     */
    public function backfill(int $dataSourceId, string $startTs, string $endTs, array $meta = []): array
    {
        $dataSource = $this->dataSourceRepository->findByIdOrFail($dataSourceId);

        return $this->runSync(
            dataSource: $dataSource,
            syncType: SyncType::HistoricalBackfill,
            syncScope: SyncScopeType::Historical,
            requestedStartTs: $startTs,
            requestedEndTs: $endTs,
            meta: $meta,
        );
    }

    /**
     * @param  array<string, mixed>  $meta
     * @return array<string, mixed>
     */
    public function gapBackfill(int $dataSourceId, ?string $gapReportId = null, ?string $startTs = null, ?string $endTs = null, array $meta = []): array
    {
        $dataSource = $this->dataSourceRepository->findByIdOrFail($dataSourceId);

        if ($gapReportId !== null) {
            $gapReport = $this->sourceGapReportRepository->findOrFail($gapReportId);
            $startTs = $gapReport->gap_start_ts?->toIso8601String();
            $endTs = $gapReport->gap_end_ts?->toIso8601String();
        }

        if ($startTs === null || $endTs === null) {
            throw new RuntimeException('gap backfill requires a gap report or an explicit range');
        }

        return $this->runSync(
            dataSource: $dataSource,
            syncType: SyncType::GapBackfill,
            syncScope: SyncScopeType::Gap,
            requestedStartTs: $startTs,
            requestedEndTs: $endTs,
            meta: array_merge($meta, ['gap_report_id' => $gapReportId]),
        );
    }

    /**
     * @param  array<string, mixed>  $meta
     * @return array<string, mixed>
     */
    public function latestProbe(int $dataSourceId, array $meta = []): array
    {
        $dataSource = $this->dataSourceRepository->findByIdOrFail($dataSourceId);
        $adapter = $this->sourceAdapterRegistry->forDataSource($dataSource);

        return [
            'data_source' => $dataSource,
            'latest_payload' => $adapter->fetchLatest($dataSource, $meta),
            'latest_health_check' => $this->dataSourceHealthCheckRepository->latestForSource($dataSourceId),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function discoverProgressivi(int $dataSourceId, string $date): array
    {
        $dataSource = $this->dataSourceRepository->findByIdOrFail($dataSourceId);
        $adapter = $this->sourceAdapterRegistry->forDataSource($dataSource);
        $config = $dataSource->parse_config ?? [];
        $progressivoMin = (int) ($config['progressivo_min'] ?? 1);
        $progressivoMax = min(288, (int) ($config['progressivo_max'] ?? 288));
        $stopAfterConsecutiveEmpty = (int) ($config['stop_after_consecutive_empty'] ?? 3);

        $valid = [];
        $warnings = [];
        $scanned = 0;
        $consecutiveEmpty = 0;
        $stopReason = 'progressivo_max_reached';

        for ($progressivo = $progressivoMin; $progressivo <= $progressivoMax; $progressivo++) {
            $scanned++;
            $result = $adapter->fetchByDateAndProgressivo($dataSource, CarbonImmutable::parse($date, 'Europe/Rome')->format('Ymd'), $progressivo);
            $type = $result['result_type'] ?? 'unknown';

            if ($type === 'valid') {
                $valid[] = $progressivo;
                $consecutiveEmpty = 0;
                continue;
            }

            if (in_array($type, ['empty', 'invalid_progressivo'], true)) {
                $consecutiveEmpty++;
                if ($consecutiveEmpty >= $stopAfterConsecutiveEmpty && $valid !== []) {
                    $stopReason = 'consecutive_empty_threshold_reached';
                    break;
                }
                continue;
            }

            $warnings[] = (string) ($result['warning'] ?? sprintf('Unexpected discovery result for progressivo %d', $progressivo));
            $stopReason = (string) $type;
            break;
        }

        $payload = [
            'date' => CarbonImmutable::parse($date, 'Europe/Rome')->toDateString(),
            'valid_progressivi' => $valid,
            'scanned_progressivi' => $scanned,
            'stop_reason' => $stopReason,
            'warnings' => array_values(array_unique($warnings)),
        ];

        $this->auditLogService->log(
            action: 'source_sync.progressivi_discovered',
            entityType: 'data_source',
            entityId: (string) $dataSource->id,
            after: $payload,
        );

        return $payload;
    }

    /**
     * @return array<string, mixed>
     */
    public function qualitySummary(): array
    {
        $latestSync = SourceSyncRun::query()
            ->whereNotNull('finished_at')
            ->latest('finished_at')
            ->first();

        return [
            'latest_sync_summary' => $latestSync?->quality_summary_json,
            'quality_score' => $latestSync?->quality_score,
            'open_issues_count' => $this->dataQualityIssueRepository->openCount(),
            'critical_issues_count' => $this->dataQualityIssueRepository->criticalOpenCount(),
            'latest_gap_count' => $latestSync?->gap_count ?? 0,
            'latest_health_status' => DataSource::query()
                ->with(['healthChecks' => fn ($query) => $query->latest('checked_at')->limit(1)])
                ->get()
                ->map(fn (DataSource $source) => [
                    'data_source_id' => $source->id,
                    'code' => $source->code,
                    'status' => $source->healthChecks->first()?->status,
                    'compatibility_score' => $source->healthChecks->first()?->details_json['compatibility_score'] ?? null,
                    'parser_version' => $source->healthChecks->first()?->details_json['parser_version'] ?? null,
                ]),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function syncActiveOfficialSources(bool $force = false): array
    {
        return $this->dataSourceRepository->allActive()
            ->filter(fn (DataSource $source) => in_array($source->source_type, ['official', 'official_http_json', 'official_web_json'], true))
            ->map(function (DataSource $source) use ($force): array {
                return $this->incremental($source->id, $force, [
                    'origin' => 'scheduled_official_incremental_sync',
                ]);
            })
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function reviewOpenGaps(): array
    {
        return $this->sourceGapReportRepository->listLatest(20)->items();
    }

    /**
     * @param  array<string, mixed>  $meta
     * @return array<string, mixed>
     */
    public function backfillHistoricalUntilUnavailable(int $dataSourceId, array $meta = []): array
    {
        $dataSource = $this->dataSourceRepository->findByIdOrFail($dataSourceId);
        $config = $dataSource->parse_config ?? [];
        $timezone = 'Europe/Rome';
        $today = CarbonImmutable::now($timezone)->startOfDay();
        $earliestStoredDate = $this->drawRepository->earliestDrawDateForSource($dataSourceId);
        $initialDate = $earliestStoredDate !== null
            ? CarbonImmutable::parse($earliestStoredDate, $timezone)->subDay()->startOfDay()
            : $today->subDay();

        $maxDaysPerRun = max(1, min(3660, (int) ($config['historical_backfill_max_days_per_run'] ?? 30)));
        $stopAfterEmptyDays = max(1, min(90, (int) ($config['historical_backfill_stop_after_empty_days'] ?? 7)));
        $emptyConsecutiveDays = 0;
        $daysScanned = 0;
        $stopReason = 'max_days_per_run_reached';
        $dailyRuns = [];
        $daysWithData = [];
        $daysWithoutData = [];
        $insertedTotal = 0;
        $duplicateTotal = 0;
        $fetchedTotal = 0;

        for ($cursor = $initialDate; $daysScanned < $maxDaysPerRun; $cursor = $cursor->subDay()) {
            $daysScanned++;
            $dayStart = $cursor->startOfDay();
            $dayEnd = $cursor->endOfDay();

            $result = $this->backfill(
                $dataSourceId,
                $dayStart->toIso8601String(),
                $dayEnd->toIso8601String(),
                array_merge($meta, [
                    'origin' => $meta['origin'] ?? 'historical_backfill_job',
                    'backfill_mode' => 'backward_until_unavailable',
                    'searched_date' => $cursor->toDateString(),
                ]),
            );

            $summary = (array) ($result['summary'] ?? []);
            $hasData = ((int) ($summary['fetched_count'] ?? 0)) > 0
                || ((int) ($summary['inserted_count'] ?? 0)) > 0
                || ((int) ($summary['duplicate_count'] ?? 0)) > 0;

            $dailyRuns[] = [
                'date' => $cursor->toDateString(),
                'status' => $result['status'] ?? 'unknown',
                'summary' => $summary,
            ];

            $insertedTotal += (int) ($summary['inserted_count'] ?? 0);
            $duplicateTotal += (int) ($summary['duplicate_count'] ?? 0);
            $fetchedTotal += (int) ($summary['fetched_count'] ?? 0);

            if ($hasData) {
                $daysWithData[] = $cursor->toDateString();
                $emptyConsecutiveDays = 0;
            } else {
                $daysWithoutData[] = $cursor->toDateString();
                $emptyConsecutiveDays++;
                if ($emptyConsecutiveDays >= $stopAfterEmptyDays) {
                    $stopReason = 'max_empty_days_reached';
                    break;
                }
            }
        }

        if ($daysScanned < $maxDaysPerRun && $stopReason !== 'max_empty_days_reached') {
            $stopReason = 'completed';
        }

        $payload = [
            'status' => 'completed',
            'data_source_id' => $dataSourceId,
            'initial_backfill_date' => $initialDate->toDateString(),
            'days_scanned' => $daysScanned,
            'days_with_data' => $daysWithData,
            'days_without_data' => $daysWithoutData,
            'inserted_total' => $insertedTotal,
            'duplicate_total' => $duplicateTotal,
            'fetched_total' => $fetchedTotal,
            'stop_reason' => $stopReason,
            'daily_runs' => $dailyRuns,
        ];

        $this->auditLogService->log(
            action: 'source_sync.backward_backfill_completed',
            entityType: 'data_source',
            entityId: (string) $dataSourceId,
            after: $payload,
        );

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $meta
     * @return array<string, mixed>
     */
    private function runSync(
        DataSource $dataSource,
        SyncType $syncType,
        SyncScopeType $syncScope,
        ?string $requestedStartTs,
        ?string $requestedEndTs,
        array $meta = [],
    ): array {
        $adapter = $this->sourceAdapterRegistry->forDataSource($dataSource);
        $syncRun = SourceSyncRun::query()->create([
            'id' => (string) Str::uuid(),
            'data_source_id' => $dataSource->id,
            'sync_type' => $syncType->value,
            'sync_scope' => $syncScope->value,
            'requested_start_ts' => $requestedStartTs,
            'requested_end_ts' => $requestedEndTs,
            'status' => SourceSyncStatus::Running->value,
            'meta' => $meta,
            'started_at' => now(),
        ]);

        $this->auditLogService->log(
            action: 'source_sync.started',
            entityType: 'source_sync_run',
            entityId: $syncRun->id,
            after: $syncRun->toArray(),
            context: ['data_source_id' => $dataSource->id],
        );

        try {
            $syncMeta = array_merge($meta, ['source_sync_run_id' => $syncRun->id]);
            $rawPayload = $adapter->fetchRange($dataSource, $requestedStartTs, $requestedEndTs, $syncMeta);
            $batch = $adapter->normalizePayload($rawPayload, $dataSource);

            $ingestRun = $this->ingestRunService->start($dataSource, $syncType->value, [
                'source_sync_run_id' => $syncRun->id,
            ]);

            $validationResults = [];
            $inserted = 0;
            $duplicates = 0;
            $rejected = 0;
            $normalizedItems = collect();
            $insertedOfficialProgressivi = [];
            $duplicateOfficialProgressivi = [];

            foreach ($batch->items as $rawItem) {
                $normalized = $this->dataNormalizer->normalize($rawItem->toArray(), $dataSource->name);
                $errors = $this->drawValidator->validate($normalized);
                $persistence = $this->drawPersistenceService->persist($ingestRun, $dataSource, $normalized, $errors);
                $officialProgressivo = $normalized->sourcePayload['official_progressivo_giornaliero'] ?? $normalized->sourcePayload['progressivoGiornaliero'] ?? null;

                $normalizedItems->push($normalized);
                $inserted += $persistence['inserted'];
                $duplicates += $persistence['duplicates'];
                $rejected += $persistence['rejected'];

                if ($officialProgressivo !== null) {
                    if ($persistence['inserted'] > 0) {
                        $insertedOfficialProgressivi[] = (int) $officialProgressivo;
                    }

                    if ($persistence['duplicates'] > 0) {
                        $duplicateOfficialProgressivi[] = (int) $officialProgressivo;
                    }
                }

                $validationResults[] = [
                    'draw_id' => null,
                    'draw_ts' => $normalized->drawTimestamp,
                    'errors' => $errors,
                    'source_payload' => $normalized->sourcePayload,
                    'row_checksum' => $normalized->rowChecksum,
                ];
            }

            $quality = $this->dataQualityService->evaluate($dataSource, $syncRun, $normalizedItems, $validationResults);
            $actualRange = $this->deriveActualRange($normalizedItems);

            $runMeta = array_merge($meta, $batch->meta, [
                'successful_official_progressivi' => $insertedOfficialProgressivi === [] ? ($batch->meta['successful_official_progressivi'] ?? []) : $insertedOfficialProgressivi,
                'duplicate_official_progressivi' => $duplicateOfficialProgressivi,
            ]);

            $syncRun->forceFill([
                'actual_start_ts' => $actualRange['actual_start_ts'],
                'actual_end_ts' => $actualRange['actual_end_ts'],
                'fetched_count' => count($batch->items),
                'inserted_count' => $inserted,
                'updated_count' => 0,
                'rejected_count' => $rejected,
                'duplicate_count' => $duplicates,
                'gap_count' => $quality['gap_count'],
                'quality_score' => $quality['quality_score'],
                'checksum' => hash('sha256', json_encode($rawPayload, JSON_THROW_ON_ERROR)),
                'quality_summary_json' => array_merge($quality['summary'], [
                    'parser_version' => $batch->meta['parser_version'] ?? null,
                    'progressivi_found' => $batch->meta['progressivi_found'] ?? null,
                    'searched_date' => $runMeta['searched_date'] ?? null,
                    'initial_official_progressivo' => $runMeta['initial_official_progressivo'] ?? null,
                    'final_official_progressivo_attempted' => $runMeta['final_official_progressivo_attempted'] ?? null,
                    'successful_official_progressivi' => $runMeta['successful_official_progressivi'] ?? [],
                    'duplicate_official_progressivi' => $runMeta['duplicate_official_progressivi'] ?? [],
                    'empty_official_progressivi' => $runMeta['empty_official_progressivi'] ?? [],
                    'stop_reason' => $runMeta['stop_reason'] ?? null,
                ]),
                'status' => ($quality['summary']['critical_count'] ?? 0) > 0
                    ? SourceSyncStatus::CompletedWithWarnings->value
                    : SourceSyncStatus::Completed->value,
                'meta' => $runMeta,
                'finished_at' => now(),
            ])->save();

            if ($syncType === SyncType::IncrementalSync) {
                $this->updateCheckpoint($dataSource, $syncRun, $actualRange['actual_end_ts']);
            }

            $this->auditLogService->log(
                action: 'source_sync.completed',
                entityType: 'source_sync_run',
                entityId: $syncRun->id,
                after: $syncRun->toArray(),
                context: ['quality_score' => $syncRun->quality_score],
            );

            return [
                'status' => 'completed',
                'run' => $syncRun->fresh(),
                'summary' => [
                    'fetched_count' => $syncRun->fetched_count,
                    'inserted_count' => $syncRun->inserted_count,
                    'duplicate_count' => $syncRun->duplicate_count,
                    'rejected_count' => $syncRun->rejected_count,
                    'gap_count' => $syncRun->gap_count,
                    'quality_score' => (float) $syncRun->quality_score,
                    'searched_date' => $runMeta['searched_date'] ?? null,
                    'initial_official_progressivo' => $runMeta['initial_official_progressivo'] ?? null,
                    'final_official_progressivo_attempted' => $runMeta['final_official_progressivo_attempted'] ?? null,
                    'successful_official_progressivi' => $runMeta['successful_official_progressivi'] ?? [],
                    'duplicate_official_progressivi' => $runMeta['duplicate_official_progressivi'] ?? [],
                    'empty_official_progressivi' => $runMeta['empty_official_progressivi'] ?? [],
                    'stop_reason' => $runMeta['stop_reason'] ?? null,
                ],
            ];
        } catch (\Throwable $exception) {
            $syncRun->forceFill([
                'status' => SourceSyncStatus::Failed->value,
                'error_summary' => $exception->getMessage(),
                'finished_at' => now(),
            ])->save();

            $this->auditLogService->log(
                action: 'source_sync.failed',
                entityType: 'source_sync_run',
                entityId: $syncRun->id,
                after: $syncRun->toArray(),
                context: ['exception' => $exception->getMessage()],
            );

            throw $exception;
        }
    }

    /**
     * @param  Collection<int, \App\DTOs\Ingest\IngestDrawItemData>  $items
     * @return array{actual_start_ts:?CarbonImmutable,actual_end_ts:?CarbonImmutable}
     */
    private function deriveActualRange(Collection $items): array
    {
        if ($items->isEmpty()) {
            return ['actual_start_ts' => null, 'actual_end_ts' => null];
        }

        $timestamps = $items->map(fn ($item) => CarbonImmutable::parse($item->drawTimestamp))->sort()->values();

        return [
            'actual_start_ts' => $timestamps->first(),
            'actual_end_ts' => $timestamps->last(),
        ];
    }

    private function updateCheckpoint(DataSource $dataSource, SourceSyncRun $syncRun, ?CarbonImmutable $actualEndTs): SourceSyncCheckpoint
    {
        $checkpoint = $this->sourceSyncCheckpointRepository->findBySourceAndType($dataSource->id, SyncType::IncrementalSync->value);

        if ($checkpoint === null) {
            $checkpoint = SourceSyncCheckpoint::query()->create([
                'id' => (string) Str::uuid(),
                'data_source_id' => $dataSource->id,
                'checkpoint_type' => SyncType::IncrementalSync->value,
                'last_synced_ts' => $actualEndTs,
                'last_successful_run_id' => $syncRun->id,
                'checkpoint_json' => [
                    'last_quality_score' => $syncRun->quality_score,
                ],
            ]);
        } else {
            $checkpoint->forceFill([
                'last_synced_ts' => $actualEndTs,
                'last_successful_run_id' => $syncRun->id,
                'checkpoint_json' => array_merge($checkpoint->checkpoint_json ?? [], [
                    'last_quality_score' => $syncRun->quality_score,
                ]),
            ])->save();
        }

        $this->auditLogService->log(
            action: 'source_sync.checkpoint_updated',
            entityType: 'source_sync_checkpoint',
            entityId: $checkpoint->id,
            after: $checkpoint->toArray(),
            context: ['source_sync_run_id' => $syncRun->id],
        );

        return $checkpoint;
    }
}
