<?php

namespace App\Services\Training;

use App\DTOs\Training\TrainingRunResultData;
use App\Models\TrainingRun;

class TrainingResultPersistenceService
{
    public function persist(TrainingRun $trainingRun, TrainingRunResultData $result): TrainingRun
    {
        $trainingRun->forceFill([
            'train_rows' => $result->trainRows,
            'validation_rows' => $result->validationRows,
            'algorithm_family' => $result->algorithmFamily,
            'algorithm_name' => $result->algorithmName,
            'algorithm_version' => $result->algorithmVersion,
            'training_mode' => $result->trainingMode,
            'calibration_enabled' => $result->calibrationEnabled,
            'calibration_method' => $result->calibrationMethod,
            'metrics' => $result->metrics,
            'benchmark_metrics' => $result->benchmarkMetrics,
            'mlflow_run_id' => $result->mlflowRunId,
            'artifact_uri' => $result->artifactUri,
            'hyperparams' => array_merge($trainingRun->hyperparams ?? [], $result->meta['resolved_hyperparams'] ?? []),
        ])->save();

        return $trainingRun->refresh();
    }
}
