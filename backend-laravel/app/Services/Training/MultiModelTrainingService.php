<?php

namespace App\Services\Training;

use App\DTOs\Training\CreateTrainingRunData;
use App\Models\TrainingRun;

class MultiModelTrainingService
{
    public function __construct(
        private readonly AlgorithmRegistryService $algorithmRegistryService,
        private readonly TrainingOrchestratorService $trainingOrchestratorService,
        private readonly TrainingRankingService $trainingRankingService,
    ) {
    }

    /**
     * @param  array<int, string>  $algorithms
     * @return array{runs: array<int, TrainingRun>, ranking: \App\Models\TrainingModelRanking}
     */
    public function run(string $featureBuildRunId, array $algorithms, ?array $trainingConfig, bool $calibrationEnabled, ?string $calibrationMethod, array $meta, string $requestId): array
    {
        $runs = [];

        foreach ($algorithms as $algorithmFamily) {
            $modelConfig = array_merge(
                $this->algorithmRegistryService->defaultsFor($algorithmFamily),
                [
                    'algorithm' => $algorithmFamily,
                    'algorithm_family' => $algorithmFamily,
                    'calibration_enabled' => $calibrationEnabled,
                    'calibration_method' => $calibrationMethod,
                ]
            );

            $runs[] = $this->trainingOrchestratorService->run(
                new CreateTrainingRunData(
                    featureBuildRunId: $featureBuildRunId,
                    trainingConfig: $trainingConfig,
                    modelConfig: $modelConfig,
                    meta: array_merge($meta, ['training_mode' => 'multimodel']),
                ),
                $requestId.'-'.$algorithmFamily,
            );
        }

        $ranking = $this->trainingRankingService->generate('same_feature_set_multi_model', $runs[0]->feature_set_version_id ?? null, null);

        return [
            'runs' => $runs,
            'ranking' => $ranking,
        ];
    }
}
