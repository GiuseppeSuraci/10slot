<?php

namespace App\DTOs\Governance;

final readonly class ApproveCandidateRequestData
{
    public function __construct(
        public ?string $reason,
        public bool $promoteNow,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function fromArray(array $payload): self
    {
        return new self(
            reason: isset($payload['reason']) ? (string) $payload['reason'] : null,
            promoteNow: (bool) ($payload['promote_now'] ?? false),
        );
    }
}
