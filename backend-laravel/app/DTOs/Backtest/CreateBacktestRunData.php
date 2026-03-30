<?php

namespace App\DTOs\Backtest;

class CreateBacktestRunData
{
    /**
     * @param  array<string, mixed>|null  $trainingConfig
     * @param  array<string, mixed>|null  $backtestConfig
     * @param  array<string, mixed>|null  $modelConfig
     * @param  array<string, mixed>  $meta
     */
    public function __construct(
        public readonly string $featureBuildRunId,
        public readonly ?array $trainingConfig,
        public readonly ?array $backtestConfig,
        public readonly ?array $modelConfig,
        public readonly array $meta,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            featureBuildRunId: (string) $data['feature_build_run_id'],
            trainingConfig: $data['training_config'] ?? null,
            backtestConfig: $data['backtest_config'] ?? null,
            modelConfig: $data['model_config'] ?? null,
            meta: $data['meta'] ?? [],
        );
    }
}
