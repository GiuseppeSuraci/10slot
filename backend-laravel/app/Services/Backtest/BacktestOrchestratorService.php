<?php

namespace App\Services\Backtest;

use App\DTOs\Backtest\BacktestRunResultData;
use App\DTOs\Backtest\CreateBacktestRunData;
use App\DTOs\Training\BenchmarkConfigData;
use App\Models\FeatureBuildRun;
use App\Repositories\BenchmarkRepository;
use App\Services\AuditLogService;
use App\Services\Improvement\ImprovementAnalysisService;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use stdClass;
use Throwable;

class BacktestOrchestratorService
{
    public function __construct(
        private readonly BenchmarkRepository $benchmarkRepository,
        private readonly BacktestRunService $backtestRunService,
        private readonly BacktestResultPersistenceService $resultPersistenceService,
        private readonly QuantBacktestClient $quantBacktestClient,
        private readonly AuditLogService $auditLogService,
        private readonly ImprovementAnalysisService $improvementAnalysisService,
    ) {
    }

    public function run(CreateBacktestRunData $requestData, string $requestId): \App\Models\BacktestRun
    {
        $featureBuildRun = FeatureBuildRun::query()
            ->with(['featureSetVersion', 'values'])
            ->findOrFail($requestData->featureBuildRunId);

        $config = array_merge([
            'minimum_train_draws' => 50,
            'test_draws_per_window' => 1,
            'step_draws' => 1,
            'window_strategy' => 'expanding',
            'rolling_train_draws' => null,
        ], $requestData->backtestConfig ?? []);

        $backtestRun = $this->backtestRunService->start(
            featureBuildRun: $featureBuildRun,
            windowStrategy: (string) $config['window_strategy'],
            config: [
                'training_config' => $requestData->trainingConfig ?? [],
                'backtest_config' => $config,
                'model_config' => $requestData->modelConfig ?? [],
            ],
        );

        $this->auditLogService->log(
            action: 'backtest.run.started',
            entityType: 'backtest_run',
            entityId: $backtestRun->id,
            after: $backtestRun->toArray(),
            context: ['request_id' => $requestId],
        );

        try {
            $benchmarks = $this->benchmarkRepository->activeDefaults();
            $envelope = $this->buildEnvelope(
                featureBuildRun: $featureBuildRun,
                benchmarkConfig: new BenchmarkConfigData($benchmarks->map(fn ($benchmark) => $benchmark->toArray())->values()->all()),
                requestData: $requestData,
                requestId: $requestId,
                runId: $backtestRun->id,
                config: $config,
            );

            $response = $this->quantBacktestClient->run($envelope);
            if (! ($response['successful'] ?? false)) {
                throw new RuntimeException('quant backtest failed with status '.$response['status']);
            }

            $result = BacktestRunResultData::fromArray($response['body']['payload'] ?? []);
            $persisted = $this->resultPersistenceService->persist($backtestRun, $result);

            $completed = $this->backtestRunService->complete(
                $backtestRun,
                $result->aggregateMetrics,
                array_merge($result->benchmarkComparison, ['warnings' => $result->warnings]),
            );

            $this->backtestRunService->audit($completed, 'backtest.windows_persisted', [
                'windows_count' => count($persisted['windows']),
                'predictions_count' => $persisted['predictions_count'],
            ]);

            $this->auditLogService->log(
                action: 'backtest.run.completed',
                entityType: 'backtest_run',
                entityId: $completed->id,
                before: $backtestRun->toArray(),
                after: $completed->toArray(),
                context: ['request_id' => $requestId],
            );

            Log::info('backtest.run.completed', [
                'request_id' => $requestId,
                'backtest_run_id' => $completed->id,
                'total_windows' => $result->totalWindows,
                'avg_hit_rate_top_20' => $result->aggregateMetrics['avg_hit_rate_top_20'] ?? null,
            ]);

            try {
                $this->improvementAnalysisService->analyzeBacktestRun($completed->id);
            } catch (Throwable $analysisThrowable) {
                Log::warning('backtest.run.improvement_analysis_failed', [
                    'request_id' => $requestId,
                    'backtest_run_id' => $completed->id,
                    'error' => $analysisThrowable->getMessage(),
                ]);
            }

            return $completed->load(['featureSetVersion', 'featureBuildRun', 'windows', 'audits']);
        } catch (Throwable $throwable) {
            $failed = $this->backtestRunService->fail($backtestRun, $throwable->getMessage());
            $this->auditLogService->log(
                action: 'backtest.run.failed',
                entityType: 'backtest_run',
                entityId: $failed->id,
                before: $backtestRun->toArray(),
                after: $failed->toArray(),
                context: ['request_id' => $requestId, 'error' => $throwable->getMessage()],
            );

            throw $throwable;
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function buildEnvelope(
        FeatureBuildRun $featureBuildRun,
        BenchmarkConfigData $benchmarkConfig,
        CreateBacktestRunData $requestData,
        string $requestId,
        string $runId,
        array $config,
    ): array {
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
            'run_id' => $runId,
            'feature_set_version' => $featureBuildRun->featureSetVersion->code,
            'dataset_range' => [
                'start_ts' => $featureBuildRun->draw_range_start_ts?->toIso8601String(),
                'end_ts' => $featureBuildRun->draw_range_end_ts?->toIso8601String(),
            ],
            'payload' => [
                'feature_rows' => $featureRows,
                'benchmark_config' => ['benchmarks' => $benchmarkConfig->benchmarks],
                'training_config' => array_merge([
                    'random_seed' => 42,
                ], $requestData->trainingConfig ?? []),
                'backtest_config' => $config,
                'model_config' => array_merge([
                    'algorithm' => 'logistic_regression',
                    'max_iter' => 1000,
                    'solver' => 'lbfgs',
                ], $requestData->modelConfig ?? []),
            ],
            'meta' => $requestData->meta === [] ? new stdClass() : $requestData->meta,
        ];
    }
}
