<?php

namespace App\Services\Features;

use App\DTOs\Features\CreateFeatureSetData;
use App\Models\FeatureSetVersion;
use App\Repositories\FeatureSetRepository;
use App\Services\AuditLogService;

class FeatureSetService
{
    public function __construct(
        private readonly FeatureSetRepository $featureSetRepository,
        private readonly FeatureSchemaService $featureSchemaService,
        private readonly AdvancedFeatureSchemaService $advancedFeatureSchemaService,
        private readonly AuditLogService $auditLogService,
    ) {
    }

    public function createDefault(?int $createdBy = null): FeatureSetVersion
    {
        $data = new CreateFeatureSetData(
            code: 'tenlotto-5m-feature-v1-default',
            name: 'TenLotto 5M Feature Set v1',
            version: 'v1',
            status: 'active',
            description: 'Baseline point-in-time safe feature set for per-number binary targets.',
            lookbackConfig: $this->featureSchemaService->defaultLookbackConfig(),
            featureSchema: $this->featureSchemaService->defaultV1Schema(),
            buildParams: $this->featureSchemaService->defaultBuildParams(),
            pointInTimeSafe: true,
            createdBy: $createdBy,
        );

        $featureSet = FeatureSetVersion::query()->updateOrCreate(
            ['code' => $data->code],
            [
                'name' => $data->name,
                'version' => $data->version,
                'status' => $data->status,
                'description' => $data->description,
                'lookback_config' => $data->lookbackConfig,
                'feature_schema' => $data->featureSchema,
                'build_params' => $data->buildParams,
                'point_in_time_safe' => $data->pointInTimeSafe,
                'created_by' => $data->createdBy,
            ],
        );

        $this->auditLogService->log(
            action: 'feature_set.created_or_updated',
            entityType: 'feature_set_version',
            entityId: (string) $featureSet->id,
            after: $featureSet->toArray(),
        );

        return $featureSet;
    }

    public function createAdvancedDefault(?int $createdBy = null): FeatureSetVersion
    {
        $data = new CreateFeatureSetData(
            code: 'tenlotto-5m-feature-v2-default',
            name: 'TenLotto 5M Feature Set v2',
            version: 'v2',
            status: 'active',
            description: 'Advanced point-in-time safe feature set with decay, streak, transition, entropy and momentum groups.',
            lookbackConfig: $this->advancedFeatureSchemaService->defaultLookbackConfig(),
            featureSchema: $this->advancedFeatureSchemaService->defaultV2Schema(),
            buildParams: $this->advancedFeatureSchemaService->defaultBuildParams(),
            pointInTimeSafe: true,
            createdBy: $createdBy,
        );

        $featureSet = FeatureSetVersion::query()->updateOrCreate(
            ['code' => $data->code],
            [
                'name' => $data->name,
                'version' => $data->version,
                'status' => $data->status,
                'description' => $data->description,
                'lookback_config' => $data->lookbackConfig,
                'feature_schema' => $data->featureSchema,
                'build_params' => $data->buildParams,
                'point_in_time_safe' => $data->pointInTimeSafe,
                'created_by' => $data->createdBy,
            ],
        );

        $this->auditLogService->log(
            action: 'feature_set.advanced_created_or_updated',
            entityType: 'feature_set_version',
            entityId: (string) $featureSet->id,
            after: $featureSet->toArray(),
        );

        return $featureSet;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(FeatureSetVersion $featureSetVersion, array $attributes): FeatureSetVersion
    {
        $before = $featureSetVersion->toArray();

        $featureSetVersion->fill(array_filter([
            'name' => $attributes['name'] ?? null,
            'status' => $attributes['status'] ?? null,
            'description' => $attributes['description'] ?? null,
            'lookback_config' => $attributes['lookback_config'] ?? null,
            'feature_schema' => $attributes['feature_schema'] ?? null,
            'build_params' => $attributes['build_params'] ?? null,
            'point_in_time_safe' => $attributes['point_in_time_safe'] ?? null,
        ], static fn ($value) => $value !== null));
        $featureSetVersion->save();

        $this->auditLogService->log(
            action: 'feature_set.updated',
            entityType: 'feature_set_version',
            entityId: (string) $featureSetVersion->id,
            before: $before,
            after: $featureSetVersion->toArray(),
        );

        return $featureSetVersion->refresh();
    }
}
