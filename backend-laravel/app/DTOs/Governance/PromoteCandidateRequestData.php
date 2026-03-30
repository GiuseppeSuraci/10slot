<?php

namespace App\DTOs\Governance;

class PromoteCandidateRequestData
{
    public function __construct(
        public readonly string $modelRegistryId,
        public readonly bool $force,
        public readonly ?string $reason,
    ) {
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function fromArray(array $payload): self
    {
        return new self(
            modelRegistryId: (string) $payload['model_registry_id'],
            force: (bool) ($payload['force'] ?? false),
            reason: $payload['reason'] ?? null,
        );
    }
}
