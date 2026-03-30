<?php

namespace App\Services\Features;

use App\Models\FeatureBuildRun;
use App\Models\FeatureGroupSnapshot;
use App\Models\FeatureSetComparison;
use App\Repositories\FeatureSetComparisonRepository;
use App\Repositories\FeatureSetRepository;
use App\Repositories\FeatureGroupSnapshotRepository;
use App\Services\AuditLogService;
use Illuminate\Support\Str;
use RuntimeException;

class FeatureSetComparisonService
{
    public function __construct(
        private readonly FeatureSetRepository $featureSetRepository,
        private readonly FeatureSetComparisonRepository $featureSetComparisonRepository,
        private readonly FeatureMetadataService $featureMetadataService,
        private readonly FeatureGroupSnapshotRepository $featureGroupSnapshotRepository,
        private readonly QuantFeatureClient $quantFeatureClient,
        private readonly AuditLogService $auditLogService,
    ) {
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function create(array $payload, string $requestId): FeatureSetComparison
    {
        $primary = $this->featureSetRepository->findOrFail((int) $payload['primary_feature_set_version_id']);
        $secondary = $this->featureSetRepository->findOrFail((int) $payload['secondary_feature_set_version_id']);
        $scope = (string) ($payload['comparison_scope'] ?? 'schema_metadata');

        $primaryBuild = FeatureBuildRun::query()->where('feature_set_version_id', $primary->id)->latest('started_at')->first();
        $secondaryBuild = FeatureBuildRun::query()->where('feature_set_version_id', $secondary->id)->latest('started_at')->first();

        $response = $this->quantFeatureClient->compareFeatureSets([
            'contract_version' => config('services.quant.contract_version'),
            'request_id' => $requestId,
            'run_id' => (string) Str::uuid(),
            'feature_set_version' => $primary->code,
            'dataset_range' => null,
            'payload' => [
                'comparison_scope' => $scope,
                'primary' => $this->featureMetadataService->summarizeSet($primary, $primaryBuild),
                'secondary' => $this->featureMetadataService->summarizeSet($secondary, $secondaryBuild),
            ],
            'meta' => [],
        ]);

        if (! ($response['successful'] ?? false)) {
            throw new RuntimeException('quant feature set comparison failed with status '.$response['status']);
        }

        $comparison = FeatureSetComparison::query()->create([
            'id' => (string) Str::uuid(),
            'primary_feature_set_version_id' => $primary->id,
            'secondary_feature_set_version_id' => $secondary->id,
            'comparison_scope' => $scope,
            'comparison_json' => $response['body']['payload']['comparison'] ?? [],
        ]);

        foreach ([$primary, $secondary] as $featureSetVersion) {
            $this->featureGroupSnapshotRepository->create([
                'id' => (string) Str::uuid(),
                'feature_set_version_id' => $featureSetVersion->id,
                'snapshot_date' => now()->toDateString(),
                'summary_json' => [
                    'feature_groups' => $featureSetVersion->feature_schema['feature_groups'] ?? [],
                    'feature_count' => count($featureSetVersion->feature_schema['feature_names'] ?? []),
                ],
            ]);
        }

        $this->auditLogService->log(
            action: 'feature_set.compared',
            entityType: 'feature_set_comparison',
            entityId: $comparison->id,
            after: $comparison->toArray(),
        );

        return $this->featureSetComparisonRepository->findOrFail($comparison->id);
    }
}
