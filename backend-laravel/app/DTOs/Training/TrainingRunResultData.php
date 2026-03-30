<?php

namespace App\DTOs\Training;

class TrainingRunResultData
{
    /**
     * @param  array<string, mixed>  $metrics
     * @param  array<string, mixed>  $benchmarkMetrics
     * @param  array<string, mixed>  $modelSignature
     * @param  array<int, string>  $warnings
     * @param  array<string, mixed>  $meta
     */
    public function __construct(
        public readonly string $status,
        public readonly ?string $runId,
        public readonly string $featureSetVersion,
        public readonly int $trainRows,
        public readonly int $validationRows,
        public readonly string $algorithm,
        public readonly string $algorithmFamily,
        public readonly string $algorithmName,
        public readonly string $algorithmVersion,
        public readonly string $trainingMode,
        public readonly bool $calibrationEnabled,
        public readonly ?string $calibrationMethod,
        public readonly array $metrics,
        public readonly array $benchmarkMetrics,
        public readonly array $modelSignature,
        public readonly ?string $artifactUri,
        public readonly ?string $mlflowRunId,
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
            trainRows: (int) $payload['train_rows'],
            validationRows: (int) $payload['validation_rows'],
            algorithm: (string) $payload['algorithm'],
            algorithmFamily: (string) ($payload['algorithm_family'] ?? $payload['algorithm']),
            algorithmName: (string) ($payload['algorithm_name'] ?? $payload['algorithm']),
            algorithmVersion: (string) $payload['algorithm_version'],
            trainingMode: (string) ($payload['training_mode'] ?? 'single_model'),
            calibrationEnabled: (bool) ($payload['calibration_enabled'] ?? false),
            calibrationMethod: $payload['calibration_method'] ?? null,
            metrics: $payload['metrics'] ?? [],
            benchmarkMetrics: $payload['benchmark_metrics'] ?? [],
            modelSignature: $payload['model_signature'] ?? [],
            artifactUri: $payload['artifact_uri'] ?? null,
            mlflowRunId: $payload['mlflow_run_id'] ?? null,
            warnings: $payload['warnings'] ?? [],
            checksum: $payload['checksum'] ?? null,
            meta: $payload['meta'] ?? [],
        );
    }
}
