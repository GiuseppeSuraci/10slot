<?php

namespace App\DTOs\Governance;

class GovernanceSettingsData
{
    /**
     * @param  array<string, mixed>  $settings
     */
    public function __construct(
        public readonly array $settings,
    ) {
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function fromArray(array $payload): self
    {
        return new self($payload['settings'] ?? $payload);
    }
}
