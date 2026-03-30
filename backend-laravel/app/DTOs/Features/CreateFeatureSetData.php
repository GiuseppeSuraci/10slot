<?php

namespace App\DTOs\Features;

class CreateFeatureSetData
{
    /**
     * @param  array<string, mixed>  $lookbackConfig
     * @param  array<string, mixed>  $featureSchema
     * @param  array<string, mixed>|null  $buildParams
     */
    public function __construct(
        public readonly string $code,
        public readonly string $name,
        public readonly string $version,
        public readonly string $status,
        public readonly ?string $description,
        public readonly array $lookbackConfig,
        public readonly array $featureSchema,
        public readonly ?array $buildParams,
        public readonly bool $pointInTimeSafe,
        public readonly ?int $createdBy,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            code: (string) $data['code'],
            name: (string) $data['name'],
            version: (string) ($data['version'] ?? 'v1'),
            status: (string) ($data['status'] ?? 'active'),
            description: $data['description'] ?? null,
            lookbackConfig: $data['lookback_config'] ?? [],
            featureSchema: $data['feature_schema'] ?? [],
            buildParams: $data['build_params'] ?? null,
            pointInTimeSafe: (bool) ($data['point_in_time_safe'] ?? true),
            createdBy: isset($data['created_by']) ? (int) $data['created_by'] : null,
        );
    }
}
