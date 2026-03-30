<?php

namespace App\DTOs\Governance;

final readonly class RollbackRequestData
{
    public function __construct(
        public ?string $targetModelRegistryId,
        public string $reason,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function fromArray(array $payload): self
    {
        return new self(
            targetModelRegistryId: isset($payload['target_model_registry_id']) ? (string) $payload['target_model_registry_id'] : null,
            reason: (string) $payload['reason'],
        );
    }
}
