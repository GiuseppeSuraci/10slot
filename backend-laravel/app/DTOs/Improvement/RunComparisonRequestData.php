<?php

namespace App\DTOs\Improvement;

class RunComparisonRequestData
{
    public function __construct(
        public readonly string $primaryRunId,
        public readonly ?string $secondaryRunId,
        public readonly string $comparisonScope,
    ) {
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function fromArray(array $payload): self
    {
        return new self(
            primaryRunId: (string) $payload['primary_run_id'],
            secondaryRunId: $payload['secondary_run_id'] ?? null,
            comparisonScope: (string) ($payload['comparison_scope'] ?? 'previous_comparable'),
        );
    }
}
