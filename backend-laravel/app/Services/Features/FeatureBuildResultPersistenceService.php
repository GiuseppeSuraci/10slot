<?php

namespace App\Services\Features;

use App\DTOs\Features\FeatureBuildResultData;
use App\Models\FeatureBuildRun;
use App\Models\FeatureSetVersion;
use App\Models\FeatureValue;
use Illuminate\Support\Facades\DB;

class FeatureBuildResultPersistenceService
{
    public function persist(FeatureSetVersion $featureSetVersion, FeatureBuildRun $run, FeatureBuildResultData $result): int
    {
        $rows = [];

        foreach ($result->featureRows as $featureRow) {
            $rows[] = [
                'feature_set_version_id' => $featureSetVersion->id,
                'feature_build_run_id' => $run->id,
                'draw_id' => $featureRow['draw_id'],
                'number' => $featureRow['number'],
                'feature_vector' => json_encode($featureRow['feature_vector'], JSON_THROW_ON_ERROR),
                'target_vector' => json_encode($featureRow['target_vector'], JSON_THROW_ON_ERROR),
                'dataset_role' => $result->meta['dataset_role'] ?? null,
                'generated_at' => $featureRow['generated_at'] ?? now(),
                'checksum' => $featureRow['checksum'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        DB::transaction(function () use ($rows): void {
            foreach (array_chunk($rows, 1000) as $chunk) {
                FeatureValue::query()->upsert(
                    $chunk,
                    ['feature_set_version_id', 'draw_id', 'number'],
                    ['feature_build_run_id', 'feature_vector', 'target_vector', 'dataset_role', 'generated_at', 'checksum', 'updated_at'],
                );
            }
        });

        return count($rows);
    }
}
