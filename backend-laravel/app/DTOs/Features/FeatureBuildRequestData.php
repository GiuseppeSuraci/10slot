<?php

namespace App\DTOs\Features;

class FeatureBuildRequestData
{
    /**
     * @param  array<string, mixed>|null  $datasetRange
     * @param  array<string, mixed>|null  $buildParams
     * @param  array<string, mixed>  $meta
     */
    public function __construct(
        public readonly int $featureSetVersionId,
        public readonly ?int $dataSourceId,
        public readonly ?array $datasetRange,
        public readonly ?array $buildParams,
        public readonly array $meta,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $datasetRange = null;
        if (isset($data['draw_range_start_ts']) || isset($data['draw_range_end_ts'])) {
            $datasetRange = [
                'start_ts' => $data['draw_range_start_ts'] ?? null,
                'end_ts' => $data['draw_range_end_ts'] ?? null,
            ];
        }

        return new self(
            featureSetVersionId: (int) $data['feature_set_version_id'],
            dataSourceId: isset($data['data_source_id']) ? (int) $data['data_source_id'] : null,
            datasetRange: $datasetRange,
            buildParams: $data['build_params'] ?? null,
            meta: $data['meta'] ?? [],
        );
    }
}
