<?php

namespace App\Services\Training;

use App\Enums\TrainingRunStatus;
use App\Models\FeatureBuildRun;
use App\Models\TrainingRun;
use App\Models\TrainingRunAudit;

class TrainingRunService
{
    /**
     * @param  array<string, mixed>|null  $hyperparams
     * @param  array<string, mixed>|null  $rankingPolicy
     */
    public function start(
        FeatureBuildRun $featureBuildRun,
        string $algorithm,
        ?array $hyperparams = null,
        ?array $rankingPolicy = null,
        ?string $algorithmFamily = null,
        ?string $algorithmName = null,
        string $trainingMode = 'single_model',
        bool $calibrationEnabled = false,
        ?string $calibrationMethod = null,
    ): TrainingRun
    {
        $run = TrainingRun::query()->create([
            'feature_set_version_id' => $featureBuildRun->feature_set_version_id,
            'feature_build_run_id' => $featureBuildRun->id,
            'dataset_start_ts' => $featureBuildRun->draw_range_start_ts,
            'dataset_end_ts' => $featureBuildRun->draw_range_end_ts,
            'algorithm' => $algorithm,
            'algorithm_family' => $algorithmFamily ?? $algorithm,
            'algorithm_name' => $algorithmName ?? $algorithm,
            'algorithm_version' => 'v1',
            'training_mode' => $trainingMode,
            'calibration_enabled' => $calibrationEnabled,
            'calibration_method' => $calibrationMethod,
            'hyperparams' => $hyperparams,
            'status' => TrainingRunStatus::Running->value,
            'ranking_policy' => $rankingPolicy,
            'started_at' => now(),
        ]);

        $this->audit($run, 'training.started', [
            'feature_build_run_id' => $featureBuildRun->id,
            'algorithm' => $algorithm,
        ]);

        return $run;
    }

    /**
     * @param  array<string, mixed>  $metrics
     * @param  array<string, mixed>  $benchmarkMetrics
     */
    public function complete(
        TrainingRun $run,
        int $trainRows,
        int $validationRows,
        string $algorithmVersion,
        array $metrics,
        array $benchmarkMetrics,
        ?string $mlflowRunId,
        ?string $artifactUri,
        ?array $hyperparams = null,
        ?array $rankingPolicy = null,
        ?string $algorithmFamily = null,
        ?string $algorithmName = null,
        ?string $trainingMode = null,
        ?bool $calibrationEnabled = null,
        ?string $calibrationMethod = null,
    ): TrainingRun {
        $run->forceFill([
            'status' => TrainingRunStatus::Completed->value,
            'train_rows' => $trainRows,
            'validation_rows' => $validationRows,
            'algorithm_family' => $algorithmFamily ?? $run->algorithm_family,
            'algorithm_name' => $algorithmName ?? $run->algorithm_name,
            'algorithm_version' => $algorithmVersion,
            'training_mode' => $trainingMode ?? $run->training_mode,
            'calibration_enabled' => $calibrationEnabled ?? $run->calibration_enabled,
            'calibration_method' => $calibrationMethod ?? $run->calibration_method,
            'metrics' => $metrics,
            'benchmark_metrics' => $benchmarkMetrics,
            'mlflow_run_id' => $mlflowRunId,
            'artifact_uri' => $artifactUri,
            'hyperparams' => $hyperparams ?? $run->hyperparams,
            'ranking_policy' => $rankingPolicy ?? $run->ranking_policy,
            'finished_at' => now(),
        ])->save();

        $this->audit($run, 'training.completed', [
            'train_rows' => $trainRows,
            'validation_rows' => $validationRows,
            'mlflow_run_id' => $mlflowRunId,
        ]);

        return $run->refresh();
    }

    public function fail(TrainingRun $run, string $message): TrainingRun
    {
        $run->forceFill([
            'status' => TrainingRunStatus::Failed->value,
            'finished_at' => now(),
            'metrics' => ['error' => $message],
        ])->save();

        $this->audit($run, 'training.failed', ['error' => $message]);

        return $run->refresh();
    }

    /**
     * @param  array<string, mixed>|null  $payload
     */
    public function audit(TrainingRun $run, string $action, ?array $payload = null): TrainingRunAudit
    {
        return TrainingRunAudit::query()->create([
            'training_run_id' => $run->id,
            'action' => $action,
            'payload_json' => $payload,
        ]);
    }
}
