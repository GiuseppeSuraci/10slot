<?php

namespace App\Services\Training;

use App\Models\TrainingModelComparison;
use App\Models\TrainingRun;
use App\Repositories\TrainingModelComparisonRepository;
use App\Services\AuditLogService;
use Illuminate\Support\Str;
use RuntimeException;

class TrainingComparisonService
{
    public function __construct(
        private readonly QuantTrainingClient $quantTrainingClient,
        private readonly TrainingModelComparisonRepository $trainingModelComparisonRepository,
        private readonly ChampionChallengerService $championChallengerService,
        private readonly AuditLogService $auditLogService,
    ) {
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function create(array $payload, string $requestId): TrainingModelComparison
    {
        $primary = TrainingRun::query()->with(['featureSetVersion'])->findOrFail($payload['primary_training_run_id']);
        $secondary = ! empty($payload['secondary_training_run_id'])
            ? TrainingRun::query()->with(['featureSetVersion'])->findOrFail($payload['secondary_training_run_id'])
            : $this->resolveComparable($primary, (string) ($payload['comparison_scope'] ?? 'same_feature_set_multi_model'));

        if (! $secondary) {
            throw new RuntimeException('No comparable training run found for requested scope.');
        }

        $response = $this->quantTrainingClient->compareRuns([
            'contract_version' => config('services.quant.contract_version'),
            'request_id' => $requestId,
            'run_id' => (string) Str::uuid(),
            'feature_set_version' => $primary->featureSetVersion->code,
            'dataset_range' => null,
            'payload' => [
                'comparison_scope' => $payload['comparison_scope'] ?? 'same_feature_set_multi_model',
                'primary_run' => $this->toComparisonPayload($primary),
                'secondary_run' => $this->toComparisonPayload($secondary),
            ],
            'meta' => [],
        ]);

        if (! ($response['successful'] ?? false)) {
            throw new RuntimeException('quant compare-runs failed with status '.$response['status']);
        }

        $comparisonPayload = $response['body']['payload']['comparison'] ?? [];
        $championId = ($comparisonPayload['champion_side'] ?? 'primary') === 'primary' ? $primary->id : $secondary->id;

        $comparison = TrainingModelComparison::query()->create([
            'id' => (string) Str::uuid(),
            'comparison_scope' => (string) ($payload['comparison_scope'] ?? 'same_feature_set_multi_model'),
            'primary_training_run_id' => $primary->id,
            'secondary_training_run_id' => $secondary->id,
            'comparison_json' => $comparisonPayload,
            'champion_training_run_id' => $championId,
        ]);

        $this->auditLogService->log(
            action: 'training.comparison.created',
            entityType: 'training_model_comparison',
            entityId: $comparison->id,
            after: $comparison->toArray(),
        );

        return $this->trainingModelComparisonRepository->findOrFail($comparison->id);
    }

    private function resolveComparable(TrainingRun $primary, string $scope): ?TrainingRun
    {
        return match ($scope) {
            'same_model_multi_feature_set' => TrainingRun::query()
                ->where('status', 'completed')
                ->where('algorithm_family', $primary->algorithm_family)
                ->where('feature_set_version_id', '!=', $primary->feature_set_version_id)
                ->latest('started_at')
                ->first(),
            'mixed_training_scope' => TrainingRun::query()
                ->where('status', 'completed')
                ->where('id', '!=', $primary->id)
                ->latest('started_at')
                ->first(),
            default => TrainingRun::query()
                ->where('status', 'completed')
                ->where('feature_set_version_id', $primary->feature_set_version_id)
                ->where('algorithm_family', '!=', $primary->algorithm_family)
                ->latest('started_at')
                ->first(),
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function toComparisonPayload(TrainingRun $run): array
    {
        return [
            'training_run_id' => $run->id,
            'algorithm_family' => $run->algorithm_family,
            'feature_set_version_id' => $run->feature_set_version_id,
            'metrics' => $run->metrics ?? [],
        ];
    }
}
