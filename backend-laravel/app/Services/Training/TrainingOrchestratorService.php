<?php

namespace App\Services\Training;

use App\DTOs\Training\BenchmarkConfigData;
use App\DTOs\Training\CreateTrainingRunData;
use App\DTOs\Training\TrainingRunResultData;
use App\Models\FeatureBuildRun;
use App\Models\TrainingRun;
use App\Repositories\BenchmarkRepository;
use App\Services\AuditLogService;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use stdClass;
use Throwable;

class TrainingOrchestratorService
{
    public function __construct(
        private readonly BenchmarkRepository $benchmarkRepository,
        private readonly TrainingRunService $trainingRunService,
        private readonly TrainingResultPersistenceService $trainingResultPersistenceService,
        private readonly QuantTrainingClient $quantTrainingClient,
        private readonly ModelRegistryService $modelRegistryService,
        private readonly AuditLogService $auditLogService,
        private readonly MlflowRunLinkService $mlflowRunLinkService,
    ) {
    }

    public function run(CreateTrainingRunData $requestData, string $requestId): TrainingRun
    {
        $featureBuildRun = FeatureBuildRun::query()
            ->with(['featureSetVersion', 'values'])
            ->findOrFail($requestData->featureBuildRunId);

        $algorithmFamily = (string) ($requestData->modelConfig['algorithm_family'] ?? $requestData->modelConfig['algorithm'] ?? 'logistic_regression');
        $calibrationEnabled = (bool) ($requestData->modelConfig['calibration_enabled'] ?? false);
        $calibrationMethod = $requestData->modelConfig['calibration_method'] ?? null;
        $trainingMode = (string) ($requestData->meta['training_mode'] ?? 'single_model');

        $benchmarks = $this->benchmarkRepository->activeDefaults();
        $trainingRun = $this->trainingRunService->start(
            featureBuildRun: $featureBuildRun,
            algorithm: $algorithmFamily,
            hyperparams: $requestData->modelConfig ?? ['max_iter' => 1000],
            rankingPolicy: ['top_k' => [10, 20], 'validation_holdout_fraction' => ($requestData->trainingConfig['validation_holdout_fraction'] ?? 0.2)],
            algorithmFamily: $algorithmFamily,
            algorithmName: $algorithmFamily,
            trainingMode: $trainingMode,
            calibrationEnabled: $calibrationEnabled,
            calibrationMethod: is_string($calibrationMethod) ? $calibrationMethod : null,
        );

        $this->auditLogService->log(
            action: 'training.run.started',
            entityType: 'training_run',
            entityId: $trainingRun->id,
            after: $trainingRun->toArray(),
            context: ['request_id' => $requestId],
        );

        try {
            $envelope = $this->buildEnvelope($featureBuildRun, new BenchmarkConfigData(
                $benchmarks->map(fn ($benchmark) => $benchmark->toArray())->values()->all()
            ), $requestData, $requestId, $trainingRun->id);

            $response = $this->quantTrainingClient->run($envelope);
            if (! ($response['successful'] ?? false)) {
                throw new RuntimeException('quant training failed with status '.$response['status']);
            }

            $result = TrainingRunResultData::fromArray($response['body']['payload'] ?? []);
            $persistedRun = $this->trainingResultPersistenceService->persist($trainingRun, $result);
            $completedRun = $this->trainingRunService->complete(
                run: $persistedRun,
                trainRows: $result->trainRows,
                validationRows: $result->validationRows,
                algorithmVersion: $result->algorithmVersion,
                metrics: $result->metrics,
                benchmarkMetrics: $result->benchmarkMetrics,
                mlflowRunId: $result->mlflowRunId,
                artifactUri: $result->artifactUri,
                hyperparams: array_merge($persistedRun->hyperparams ?? [], $result->meta['resolved_hyperparams'] ?? []),
                rankingPolicy: array_merge($persistedRun->ranking_policy ?? [], [
                    'warnings' => $result->warnings,
                    'calibration' => $result->meta['calibration'] ?? null,
                ]),
                algorithmFamily: $result->algorithmFamily,
                algorithmName: $result->algorithmName,
                trainingMode: $result->trainingMode,
                calibrationEnabled: $result->calibrationEnabled,
                calibrationMethod: $result->calibrationMethod,
            );

            $modelRegistry = $this->modelRegistryService->register($completedRun->load('featureSetVersion'), $result);
            $this->trainingRunService->audit($completedRun, 'training.model_registered', [
                'model_registry_id' => $modelRegistry->id,
            ]);

            $this->auditLogService->log(
                action: 'training.run.completed',
                entityType: 'training_run',
                entityId: $completedRun->id,
                before: $trainingRun->toArray(),
                after: $completedRun->toArray(),
                context: [
                    'request_id' => $requestId,
                    'mlflow_url' => $this->mlflowRunLinkService->makeUrl($result->mlflowRunId),
                ],
            );

            Log::info('training.run.completed', [
                'request_id' => $requestId,
                'training_run_id' => $completedRun->id,
                'train_rows' => $result->trainRows,
                'validation_rows' => $result->validationRows,
                'top_10_hit_rate' => $result->metrics['top_10_hit_rate'] ?? null,
                'top_20_hit_rate' => $result->metrics['top_20_hit_rate'] ?? null,
            ]);

            return $completedRun->load(['featureSetVersion', 'featureBuildRun', 'modelRegistry', 'audits']);
        } catch (Throwable $throwable) {
            $failed = $this->trainingRunService->fail($trainingRun, $throwable->getMessage());
            $this->auditLogService->log(
                action: 'training.run.failed',
                entityType: 'training_run',
                entityId: $failed->id,
                before: $trainingRun->toArray(),
                after: $failed->toArray(),
                context: ['request_id' => $requestId, 'error' => $throwable->getMessage()],
            );

            throw $throwable;
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function buildEnvelope(FeatureBuildRun $featureBuildRun, BenchmarkConfigData $benchmarkConfig, CreateTrainingRunData $requestData, string $requestId, string $trainingRunId): array
    {
        $algorithmFamily = (string) ($requestData->modelConfig['algorithm_family'] ?? $requestData->modelConfig['algorithm'] ?? 'logistic_regression');

        $featureRows = $featureBuildRun->values
            ->sortBy(static fn ($value) => sprintf('%s-%03d', (string) ($value->target_vector['target_draw_ts'] ?? ''), $value->number))
            ->values()
            ->map(static fn ($value) => [
                'id' => $value->id,
                'draw_id' => $value->draw_id,
                'number' => $value->number,
                'feature_vector' => $value->feature_vector,
                'target_vector' => $value->target_vector,
                'generated_at' => $value->generated_at?->toIso8601String(),
            ])
            ->all();

        return [
            'contract_version' => config('services.quant.contract_version'),
            'request_id' => $requestId,
            'run_id' => $trainingRunId,
            'feature_set_version' => $featureBuildRun->featureSetVersion->code,
            'dataset_range' => [
                'start_ts' => $featureBuildRun->draw_range_start_ts?->toIso8601String(),
                'end_ts' => $featureBuildRun->draw_range_end_ts?->toIso8601String(),
            ],
            'payload' => [
                'feature_rows' => $featureRows,
                'benchmark_config' => ['benchmarks' => $benchmarkConfig->benchmarks],
                'training_config' => array_merge([
                    'validation_holdout_fraction' => 0.2,
                    'random_seed' => 42,
                ], $requestData->trainingConfig ?? []),
                'model_config' => array_merge([
                    'algorithm' => $algorithmFamily,
                    'algorithm_family' => $algorithmFamily,
                    'max_iter' => 1000,
                    'solver' => 'lbfgs',
                ], $requestData->modelConfig ?? []),
            ],
            'meta' => $requestData->meta === [] ? new stdClass() : $requestData->meta,
        ];
    }
}
