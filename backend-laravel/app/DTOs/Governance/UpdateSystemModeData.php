<?php

namespace App\DTOs\Governance;

final readonly class UpdateSystemModeData
{
    public function __construct(
        public string $modeName,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function fromArray(array $payload): self
    {
        return new self(modeName: (string) $payload['mode_name']);
    }
}
