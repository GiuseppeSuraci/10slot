<?php

namespace App\DTOs\Backtest;

class BacktestRunResultData
{
    /**
     * @param  array<string, mixed>  $aggregateMetrics
     * @param  array<string, mixed>  $benchmarkComparison
     * @param  array<int, BacktestWindowResultData>  $windows
     * @param  array<int, string>  $warnings
     * @param  array<string, mixed>  $meta
     */
    public function __construct(
        public readonly string $status,
        public readonly ?string $runId,
        public readonly string $featureSetVersion,
        public readonly string $windowStrategy,
        public readonly int $totalWindows,
        public readonly array $aggregateMetrics,
        public readonly array $benchmarkComparison,
        public readonly array $windows,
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
            windowStrategy: (string) $payload['window_strategy'],
            totalWindows: (int) $payload['total_windows'],
            aggregateMetrics: $payload['aggregate_metrics'] ?? [],
            benchmarkComparison: $payload['benchmark_comparison'] ?? [],
            windows: array_map(
                static fn (array $window) => BacktestWindowResultData::fromArray($window),
                $payload['windows'] ?? [],
            ),
            warnings: $payload['warnings'] ?? [],
            checksum: $payload['checksum'] ?? null,
            meta: $payload['meta'] ?? [],
        );
    }
}
