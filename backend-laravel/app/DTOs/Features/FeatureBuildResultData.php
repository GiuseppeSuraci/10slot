<?php

namespace App\DTOs\Features;

class FeatureBuildResultData
{
    /**
     * @param  array<int, array<string, mixed>>  $featureRows
     * @param  array<string, mixed>  $schemaSummary
     * @param  array<string, mixed>  $featureMetadataSummary
     * @param  array<int, string>  $warnings
     * @param  array<string, mixed>  $meta
     */
    public function __construct(
        public readonly string $status,
        public readonly ?string $runId,
        public readonly string $featureSetVersion,
        public readonly int $totalDrawsProcessed,
        public readonly int $totalRowsGenerated,
        public readonly ?float $completenessRatio,
        public readonly array $featureRows,
        public readonly array $schemaSummary,
        public readonly array $featureMetadataSummary,
        public readonly array $warnings,
        public readonly ?string $checksum,
        public readonly array $meta,
    ) {
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function fromArray(array $payload): self
    {
        return new self(
            status: (string) $payload['status'],
            runId: $payload['run_id'] ?? null,
            featureSetVersion: (string) $payload['feature_set_version'],
            totalDrawsProcessed: (int) $payload['total_draws_processed'],
            totalRowsGenerated: (int) $payload['total_rows_generated'],
            completenessRatio: isset($payload['completeness_ratio']) ? (float) $payload['completeness_ratio'] : null,
            featureRows: $payload['feature_rows'] ?? [],
            schemaSummary: $payload['schema_summary'] ?? [],
            featureMetadataSummary: $payload['feature_metadata_summary'] ?? [],
            warnings: $payload['warnings'] ?? [],
            checksum: $payload['checksum'] ?? null,
            meta: $payload['meta'] ?? [],
        );
    }
}
