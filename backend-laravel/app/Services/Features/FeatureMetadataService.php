<?php

namespace App\Services\Features;

use App\Models\FeatureBuildRun;
use App\Models\FeatureSetVersion;

class FeatureMetadataService
{
    /**
     * @return array<string, mixed>
     */
    public function summarizeSet(FeatureSetVersion $featureSetVersion, ?FeatureBuildRun $latestBuildRun = null): array
    {
        return [
            'feature_schema' => $featureSetVersion->feature_schema,
            'feature_groups' => $featureSetVersion->feature_schema['feature_groups'] ?? [],
            'build_completeness' => $latestBuildRun?->completeness_ratio,
            'feature_metadata_summary' => $latestBuildRun?->meta['feature_metadata_summary'] ?? [],
            'schema_summary' => $latestBuildRun?->meta['schema_summary'] ?? [],
        ];
    }
}
