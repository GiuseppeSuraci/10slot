<?php

namespace App\Services\Features;

use App\Enums\FeatureBuildRunStatus;
use App\Models\FeatureBuildAudit;
use App\Models\FeatureBuildRun;
use App\Models\FeatureSetVersion;

class FeatureBuildRunService
{
    /**
     * @param  array<string, mixed>|null  $meta
     */
    public function start(FeatureSetVersion $featureSetVersion, ?int $dataSourceId = null, ?array $datasetRange = null, ?array $meta = null): FeatureBuildRun
    {
        $run = FeatureBuildRun::query()->create([
            'feature_set_version_id' => $featureSetVersion->id,
            'data_source_id' => $dataSourceId,
            'started_at' => now(),
            'status' => FeatureBuildRunStatus::Running->value,
            'draw_range_start_ts' => $datasetRange['start_ts'] ?? null,
            'draw_range_end_ts' => $datasetRange['end_ts'] ?? null,
            'contract_version' => config('services.quant.contract_version'),
            'meta' => $meta ?? [],
        ]);

        $this->audit($run, 'feature_build.started', [
            'feature_set_version_id' => $featureSetVersion->id,
            'dataset_range' => $datasetRange,
        ]);

        return $run;
    }

    /**
     * @param  array<string, mixed>|null  $meta
     */
    public function complete(FeatureBuildRun $run, int $totalDrawsProcessed, int $totalRowsGenerated, ?float $completenessRatio, ?string $checksum, ?string $quantRequestId, ?array $meta = null): FeatureBuildRun
    {
        $run->forceFill([
            'status' => FeatureBuildRunStatus::Completed->value,
            'finished_at' => now(),
            'total_draws_processed' => $totalDrawsProcessed,
            'total_rows_generated' => $totalRowsGenerated,
            'completeness_ratio' => $completenessRatio,
            'checksum' => $checksum,
            'quant_request_id' => $quantRequestId,
            'meta' => array_merge($run->meta ?? [], $meta ?? []),
        ])->save();

        $this->audit($run, 'feature_build.completed', [
            'total_draws_processed' => $totalDrawsProcessed,
            'total_rows_generated' => $totalRowsGenerated,
            'completeness_ratio' => $completenessRatio,
        ]);

        return $run->refresh();
    }

    /**
     * @param  array<string, mixed>|null  $meta
     */
    public function fail(FeatureBuildRun $run, string $errorSummary, ?array $meta = null): FeatureBuildRun
    {
        $run->forceFill([
            'status' => FeatureBuildRunStatus::Failed->value,
            'finished_at' => now(),
            'error_summary' => $errorSummary,
            'meta' => array_merge($run->meta ?? [], $meta ?? []),
        ])->save();

        $this->audit($run, 'feature_build.failed', [
            'error_summary' => $errorSummary,
        ]);

        return $run->refresh();
    }

    /**
     * @param  array<string, mixed>|null  $payload
     */
    public function audit(FeatureBuildRun $run, string $action, ?array $payload = null): FeatureBuildAudit
    {
        return FeatureBuildAudit::query()->create([
            'feature_build_run_id' => $run->id,
            'action' => $action,
            'payload_json' => $payload,
        ]);
    }
}
