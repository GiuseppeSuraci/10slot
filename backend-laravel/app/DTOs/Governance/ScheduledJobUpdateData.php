<?php

namespace App\DTOs\Governance;

class ScheduledJobUpdateData
{
    public function __construct(
        public readonly bool $isEnabled,
        public readonly ?string $scheduleExpression = null,
        public readonly ?string $title = null,
        public readonly ?string $description = null,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function fromArray(array $payload): self
    {
        return new self(
            isEnabled: (bool) ($payload['is_enabled'] ?? true),
            scheduleExpression: isset($payload['schedule_expression']) ? (string) $payload['schedule_expression'] : null,
            title: isset($payload['title']) ? (string) $payload['title'] : null,
            description: isset($payload['description']) ? (string) $payload['description'] : null,
        );
    }
}
