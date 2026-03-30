<?php

namespace App\DTOs\Governance;

class HousekeepingRequestData
{
    /**
     * @param array<string, mixed>|null $context
     */
    public function __construct(
        public readonly string $runType = 'manual',
        public readonly ?array $context = null,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function fromArray(array $payload): self
    {
        return new self(
            runType: (string) ($payload['run_type'] ?? 'manual'),
            context: isset($payload['context_json']) && is_array($payload['context_json']) ? $payload['context_json'] : null,
        );
    }
}
