<?php

namespace App\DTOs\Governance;

final readonly class UpdatePolicyRuleData
{
    /**
     * @param array<int, array<string, mixed>> $updates
     */
    public function __construct(
        public array $updates,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function fromArray(array $payload): self
    {
        return new self(updates: (array) $payload['updates']);
    }
}
