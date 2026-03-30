<?php

namespace App\DTOs\Governance;

final readonly class CreateShadowRunData
{
    public function __construct(
        public string $modelRegistryId,
        public ?string $sourceBacktestRunId,
        public ?string $reason,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function fromArray(array $payload): self
    {
        return new self(
            modelRegistryId: (string) $payload['model_registry_id'],
            sourceBacktestRunId: isset($payload['source_backtest_run_id']) ? (string) $payload['source_backtest_run_id'] : null,
            reason: isset($payload['reason']) ? (string) $payload['reason'] : null,
        );
    }
}
