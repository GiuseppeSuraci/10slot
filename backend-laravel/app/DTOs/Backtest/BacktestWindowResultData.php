<?php

namespace App\DTOs\Backtest;

class BacktestWindowResultData
{
    /**
     * @param  array<string, mixed>  $metrics
     * @param  array<string, mixed>  $benchmarkMetrics
     * @param  array<int, array<string, mixed>>  $predictions
     */
    public function __construct(
        public readonly int $windowIndex,
        public readonly ?string $trainStartTs,
        public readonly ?string $trainEndTs,
        public readonly string $testStartTs,
        public readonly string $testEndTs,
        public readonly int $trainDrawCount,
        public readonly int $testDrawCount,
        public readonly array $metrics,
        public readonly array $benchmarkMetrics,
        public readonly array $predictions,
    ) {
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function fromArray(array $payload): self
    {
        return new self(
            windowIndex: (int) $payload['window_index'],
            trainStartTs: $payload['train_start_ts'] ?? null,
            trainEndTs: $payload['train_end_ts'] ?? null,
            testStartTs: (string) $payload['test_start_ts'],
            testEndTs: (string) $payload['test_end_ts'],
            trainDrawCount: (int) $payload['train_draw_count'],
            testDrawCount: (int) $payload['test_draw_count'],
            metrics: $payload['metrics'] ?? [],
            benchmarkMetrics: $payload['benchmark_metrics'] ?? [],
            predictions: $payload['predictions'] ?? [],
        );
    }
}
