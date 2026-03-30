<?php

namespace App\Services\Features;

use App\DTOs\Features\FeatureBuildRequestData;
use App\DTOs\Features\FeatureBuildResultData;
use App\Models\FeatureBuildRun;
use App\Repositories\FeatureSetRepository;
use App\Services\AuditLogService;
use stdClass;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class FeatureBuildOrchestratorService
{
    public function __construct(
        private readonly FeatureSetRepository $featureSetRepository,
        private readonly FeatureBuildRunService $featureBuildRunService,
        private readonly FeatureBuildResultPersistenceService $resultPersistenceService,
        private readonly QuantFeatureClient $quantFeatureClient,
        private readonly AuditLogService $auditLogService,
    ) {
    }

    public function build(FeatureBuildRequestData $requestData, string $requestId): FeatureBuildRun
    {
        $featureSetVersion = $this->featureSetRepository->findOrFail($requestData->featureSetVersionId);
        $draws = $this->loadDraws($requestData);

        $run = $this->featureBuildRunService->start(
            featureSetVersion: $featureSetVersion,
            dataSourceId: $requestData->dataSourceId,
            datasetRange: $requestData->datasetRange,
            meta: ['request_id' => $requestId, 'draw_count' => $draws->count()],
        );

        $this->auditLogService->log(
            action: 'feature_build.run.started',
            entityType: 'feature_build_run',
            entityId: $run->id,
            after: $run->toArray(),
            context: ['request_id' => $requestId],
        );

        try {
            $envelope = $this->buildEnvelope($featureSetVersion->toArray(), $requestData, $draws, $requestId, $run->id);
            $response = $this->usesAdvancedBuild(
                $featureSetVersion->version,
                $featureSetVersion->build_params ?? [],
                $featureSetVersion->feature_schema ?? [],
                $featureSetVersion->code ?? null,
            )
                ? $this->quantFeatureClient->buildAdvanced($envelope)
                : $this->quantFeatureClient->build($envelope);

            if (! ($response['successful'] ?? false)) {
                throw new RuntimeException('quant feature build failed with status '.$response['status']);
            }

            $payload = $response['body']['payload'] ?? [];
            $result = FeatureBuildResultData::fromArray($payload);
            $persistedRows = $this->resultPersistenceService->persist($featureSetVersion, $run, $result);

            $completedRun = $this->featureBuildRunService->complete(
                run: $run,
                totalDrawsProcessed: $result->totalDrawsProcessed,
                totalRowsGenerated: $persistedRows,
                completenessRatio: $result->completenessRatio,
                checksum: $result->checksum,
                quantRequestId: $response['body']['request_id'] ?? $requestId,
                meta: [
                    'warnings' => $result->warnings,
                    'schema_summary' => $result->schemaSummary,
                    'feature_metadata_summary' => $result->featureMetadataSummary,
                    'dataset_role' => $result->meta['dataset_role'] ?? null,
                    'total_rows_from_quant' => $result->totalRowsGenerated,
                ],
            );

            $this->featureBuildRunService->audit($completedRun, 'feature_values.persisted', [
                'persisted_rows' => $persistedRows,
            ]);

            $this->auditLogService->log(
                action: 'feature_build.run.completed',
                entityType: 'feature_build_run',
                entityId: $completedRun->id,
                before: $run->toArray(),
                after: $completedRun->toArray(),
                context: ['request_id' => $requestId],
            );

            Log::info('feature_build.run.completed', [
                'request_id' => $requestId,
                'feature_build_run_id' => $completedRun->id,
                'feature_set_version_id' => $featureSetVersion->id,
                'total_draws_processed' => $result->totalDrawsProcessed,
                'total_rows_generated' => $persistedRows,
            ]);

            return $completedRun->load('featureSetVersion');
        } catch (Throwable $throwable) {
            $failedRun = $this->featureBuildRunService->fail($run, $throwable->getMessage(), ['request_id' => $requestId]);

            $this->auditLogService->log(
                action: 'feature_build.run.failed',
                entityType: 'feature_build_run',
                entityId: $failedRun->id,
                before: $run->toArray(),
                after: $failedRun->toArray(),
                context: ['request_id' => $requestId, 'error' => $throwable->getMessage()],
            );

            throw $throwable;
        }
    }

    /**
     * @return Collection<int, \App\Models\Draw>
     */
    private function loadDraws(FeatureBuildRequestData $requestData): Collection
    {
        return \App\Models\Draw::query()
            ->where('is_valid', true)
            ->when($requestData->dataSourceId !== null, fn ($query) => $query->where('data_source_id', $requestData->dataSourceId))
            ->when($requestData->datasetRange['start_ts'] ?? null, fn ($query, $startTs) => $query->where('draw_ts', '>=', $startTs))
            ->when($requestData->datasetRange['end_ts'] ?? null, fn ($query, $endTs) => $query->where('draw_ts', '<=', $endTs))
            ->orderBy('draw_ts')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $featureSetVersion
     * @param  Collection<int, \App\Models\Draw>  $draws
     * @return array<string, mixed>
     */
    private function buildEnvelope(array $featureSetVersion, FeatureBuildRequestData $requestData, Collection $draws, string $requestId, string $runId): array
    {
        return [
            'contract_version' => config('services.quant.contract_version'),
            'request_id' => $requestId,
            'run_id' => $runId,
            'feature_set_version' => $featureSetVersion['code'],
            'dataset_range' => $requestData->datasetRange,
            'payload' => [
                'draws' => $draws->map(static fn ($draw) => [
                    'draw_id' => $draw->id,
                    'draw_timestamp' => $draw->draw_ts->toIso8601String(),
                    'numbers' => $draw->numbers_json,
                    'source_name' => $draw->source_name,
                    'row_checksum' => $draw->row_checksum,
                ])->values()->all(),
                'lookback_config' => $featureSetVersion['lookback_config'],
                'feature_schema' => $featureSetVersion['feature_schema'],
                'build_params' => array_merge($featureSetVersion['build_params'] ?? [], $requestData->buildParams ?? []),
                'feature_groups' => $featureSetVersion['feature_schema']['feature_groups'] ?? [],
            ],
            'meta' => $requestData->meta === [] ? new stdClass() : $requestData->meta,
        ];
    }

    /**
     * @param  array<string, mixed>  $buildParams
     * @param  array<string, mixed>  $featureSchema
     */
    private function usesAdvancedBuild(string $featureSetVersion, array $buildParams, array $featureSchema = [], ?string $featureSetCode = null): bool
    {
        return $featureSetVersion === 'v2'
            || ($buildParams['schema_version'] ?? null) === 'v2'
            || str_contains((string) $featureSetCode, 'v2')
            || in_array('advanced_frequency', $featureSchema['feature_groups'] ?? [], true)
            || in_array('weighted_frequency_last_72', $featureSchema['feature_names'] ?? [], true);
    }
}
