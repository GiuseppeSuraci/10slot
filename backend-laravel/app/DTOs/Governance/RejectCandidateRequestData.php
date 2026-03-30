<?php

namespace App\DTOs\Governance;

final readonly class RejectCandidateRequestData
{
    public function __construct(
        public string $reason,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function fromArray(array $payload): self
    {
        return new self(reason: (string) $payload['reason']);
    }
}
