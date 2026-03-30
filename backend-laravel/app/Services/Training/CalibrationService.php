<?php

namespace App\Services\Training;

use App\Enums\CalibrationRunStatus;
use App\Models\CalibrationRun;
use App\Models\TrainingRun;
use App\Repositories\BenchmarkRepository;
use App\Repositories\CalibrationRunRepository;
use App\Services\AuditLogService;
use Illuminate\Support\Str;
use RuntimeException;

class CalibrationService
{
    public function __construct(
        private readonly BenchmarkRepository $benchmarkRepository,
        private readonly QuantTrainingClient $quantTrainingClient,
        private readonly CalibrationRunRepository $calibrationRunRepository,
        private readonly AuditLogService $auditLogService,
    ) {
    }

    public function create(string $trainingRunId, string $calibrationMethod, string $requestId): CalibrationRun
    {
        $trainingRun = TrainingRun::query()
            ->with(['featureBuildRun.featureSetVersion', 'featureBuildRun.values'])
            ->findOrFail($trainingRunId);

        $run = CalibrationRun::query()->create([
            'id' => (string) Str::uuid(),
            'training_run_id' => $trainingRun->id,
            'calibration_method' => $calibrationMethod,
            'status' => CalibrationRunStatus::Running->value,
            'metrics_before_json' => [],
            'metrics_after_json' => [],
        ]);

        $featureBuildRun = $trainingRun->featureBuildRun;
        $benchmarks = $this->benchmarkRepository->activeDefaults();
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

        $response = $this->quantTrainingClient->run([
            'contract_version' => config('services.quant.contract_version'),
            'request_id' => $requestId,
            'run_id' => $run->id,
            'feature_set_version' => $featureBuildRun->featureSetVersion->code,
            'dataset_range' => null,
            'payload' => [
                'feature_rows' => $featureRows,
                'benchmark_config' => ['benchmarks' => $benchmarks->map(fn ($benchmark) => $benchmark->toArray())->values()->all()],
                'training_config' => ['validation_holdout_fraction' => 0.2, 'random_seed' => 42],
                'model_config' => array_merge($trainingRun->hyperparams ?? [], [
                    'algorithm' => $trainingRun->algorithm_family ?? $trainingRun->algorithm,
                    'algorithm_family' => $trainingRun->algorithm_family ?? $trainingRun->algorithm,
                    'calibration_enabled' => true,
                    'calibration_method' => $calibrationMethod,
                ]),
            ],
            'meta' => ['origin' => 'calibration_run'],
        ]);

        if (! ($response['successful'] ?? false)) {
            $run->update(['status' => CalibrationRunStatus::Failed->value]);
            throw new RuntimeException('quant calibration replay failed with status '.$response['status']);
        }

        $payload = $response['body']['payload'] ?? [];
        $calibration = $payload['meta']['calibration'] ?? null;
        if (! is_array($calibration)) {
            $run->update(['status' => CalibrationRunStatus::Failed->value]);
            throw new RuntimeException('quant training did not return calibration payload');
        }

        $run->update([
            'status' => CalibrationRunStatus::Completed->value,
            'metrics_before_json' => $calibration['metrics_before'] ?? [],
            'metrics_after_json' => $calibration['metrics_after'] ?? [],
            'artifact_uri' => $payload['artifact_uri'] ?? null,
        ]);

        $this->auditLogService->log(
            action: 'training.calibration.created',
            entityType: 'calibration_run',
            entityId: $run->id,
            after: $run->fresh()->toArray(),
        );

        return $this->calibrationRunRepository->findOrFail($run->id);
    }
}
