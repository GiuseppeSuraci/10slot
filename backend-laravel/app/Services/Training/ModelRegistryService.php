<?php

namespace App\Services\Training;

use App\DTOs\Training\TrainingRunResultData;
use App\Enums\ModelStage;
use App\Models\ModelRegistry;
use App\Models\TrainingRun;
use App\Services\AuditLogService;

class ModelRegistryService
{
    public function __construct(private readonly AuditLogService $auditLogService)
    {
    }

    public function register(TrainingRun $trainingRun, TrainingRunResultData $result): ModelRegistry
    {
        $modelName = sprintf('tenlotto-%s-%s', $trainingRun->featureSetVersion->code, $trainingRun->algorithm);
        $modelVersion = now()->format('YmdHis').'-'.substr($trainingRun->id, 0, 8);

        $registry = ModelRegistry::query()->create([
            'training_run_id' => $trainingRun->id,
            'model_name' => $modelName,
            'model_version' => $modelVersion,
            'algorithm_family' => $result->algorithmFamily,
            'algorithm_name' => $result->algorithmName,
            'stage' => ModelStage::Candidate->value,
            'is_active' => false,
            'storage_uri' => $result->artifactUri ?? 'local://artifacts/'.$trainingRun->id,
            'signature_json' => $result->modelSignature,
            'training_metrics' => $result->metrics,
            'benchmark_metrics' => $result->benchmarkMetrics,
        ]);

        $this->auditLogService->log(
            action: 'model_registry.created',
            entityType: 'model_registry',
            entityId: $registry->id,
            after: $registry->toArray(),
        );

        return $registry;
    }
}
