<?php

namespace App\Services\Features;

use App\Enums\FeatureUsefulnessStatus;
use App\Models\BacktestRun;
use App\Models\FeatureBuildRun;
use App\Models\FeatureUsefulnessRun;
use App\Models\FeatureValue;
use App\Models\TrainingRun;
use App\Repositories\FeatureBuildRunRepository;
use App\Repositories\FeatureSetRepository;
use App\Repositories\FeatureUsefulnessItemRepository;
use App\Repositories\FeatureUsefulnessRunRepository;
use App\Services\AuditLogService;
use Illuminate\Support\Str;
use RuntimeException;

class FeatureUsefulnessService
{
    public function __construct(
        private readonly FeatureSetRepository $featureSetRepository,
        private readonly FeatureBuildRunRepository $featureBuildRunRepository,
        private readonly FeatureUsefulnessRunRepository $featureUsefulnessRunRepository,
        private readonly FeatureUsefulnessItemRepository $featureUsefulnessItemRepository,
        private readonly QuantFeatureClient $quantFeatureClient,
        private readonly FeatureRecommendationService $featureRecommendationService,
        private readonly AuditLogService $auditLogService,
    ) {
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function create(array $payload, string $requestId): FeatureUsefulnessRun
    {
        $featureSetVersion = $this->featureSetRepository->findOrFail((int) $payload['feature_set_version_id']);

        $run = FeatureUsefulnessRun::query()->create([
            'id' => (string) Str::uuid(),
            'feature_set_version_id' => $featureSetVersion->id,
            'source_training_run_id' => $payload['source_training_run_id'] ?? null,
            'source_backtest_run_id' => $payload['source_backtest_run_id'] ?? null,
            'status' => FeatureUsefulnessStatus::Running->value,
            'method' => (string) ($payload['method'] ?? 'variance_redundancy_v1'),
        ]);

        $buildRun = $this->resolveSourceBuildRun($featureSetVersion->id, $payload);
        $featureRows = FeatureValue::query()
            ->where('feature_build_run_id', $buildRun->id)
            ->orderBy('draw_id')
            ->orderBy('number')
            ->get()
            ->map(static fn (FeatureValue $value) => [
                'draw_id' => $value->draw_id,
                'number' => $value->number,
                'feature_vector' => $value->feature_vector,
                'target_vector' => $value->target_vector,
            ])
            ->values()
            ->all();

        $response = $this->quantFeatureClient->analyzeUsefulness([
            'contract_version' => config('services.quant.contract_version'),
            'request_id' => $requestId,
            'run_id' => $run->id,
            'feature_set_version' => $featureSetVersion->code,
            'dataset_range' => null,
            'payload' => [
                'feature_rows' => $featureRows,
                'feature_schema' => $featureSetVersion->feature_schema,
                'method' => $run->method,
            ],
            'meta' => [],
        ]);

        if (! ($response['successful'] ?? false)) {
            $run->update(['status' => FeatureUsefulnessStatus::Failed->value]);
            throw new RuntimeException('quant feature usefulness failed with status '.$response['status']);
        }

        $quantPayload = $response['body']['payload'] ?? [];
        $items = $quantPayload['items'] ?? [];

        $this->featureUsefulnessItemRepository->persistMany(array_map(function (array $item) use ($run): array {
            return [
                'id' => (string) Str::uuid(),
                'feature_usefulness_run_id' => $run->id,
                'feature_name' => $item['feature_name'],
                'feature_group' => $item['feature_group'] ?? null,
                'usefulness_score' => $item['usefulness_score'] ?? null,
                'stability_score' => $item['stability_score'] ?? null,
                'redundancy_score' => $item['redundancy_score'] ?? null,
                'null_ratio' => $item['null_ratio'] ?? null,
                'recommendation' => $item['recommendation'] ?? null,
                'summary_json' => $item['summary_json'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }, $items));

        $run->update([
            'status' => FeatureUsefulnessStatus::Completed->value,
            'summary_json' => array_merge($quantPayload['summary'] ?? [], $this->featureRecommendationService->summarize($items)),
        ]);

        $this->auditLogService->log(
            action: 'feature_usefulness.completed',
            entityType: 'feature_usefulness_run',
            entityId: $run->id,
            after: $run->fresh()->toArray(),
            context: ['feature_set_version_id' => $featureSetVersion->id],
        );

        return $this->featureUsefulnessRunRepository->findOrFail($run->id);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function resolveSourceBuildRun(int $featureSetVersionId, array $payload): FeatureBuildRun
    {
        if (! empty($payload['source_training_run_id'])) {
            $trainingRun = TrainingRun::query()->findOrFail($payload['source_training_run_id']);
            return FeatureBuildRun::query()->findOrFail($trainingRun->feature_build_run_id);
        }

        if (! empty($payload['source_backtest_run_id'])) {
            $backtestRun = BacktestRun::query()->findOrFail($payload['source_backtest_run_id']);
            return FeatureBuildRun::query()->findOrFail($backtestRun->feature_build_run_id);
        }

        return FeatureBuildRun::query()
            ->where('feature_set_version_id', $featureSetVersionId)
            ->where('status', 'completed')
            ->latest('started_at')
            ->firstOrFail();
    }
}
