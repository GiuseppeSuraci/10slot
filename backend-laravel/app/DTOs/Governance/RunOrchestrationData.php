<?php

namespace App\DTOs\Governance;

class RunOrchestrationData
{
    /**
     * @param array<string, mixed>|null $triggerContext
     */
    public function __construct(
        public readonly string $orchestrationType,
        public readonly string $triggeredBy,
        public readonly ?array $triggerContext = null,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function fromArray(array $payload): self
    {
        return new self(
            orchestrationType: (string) ($payload['orchestration_type'] ?? 'continuous_evaluation_cycle'),
            triggeredBy: (string) ($payload['triggered_by'] ?? 'manual'),
            triggerContext: isset($payload['trigger_context_json']) && is_array($payload['trigger_context_json'])
                ? $payload['trigger_context_json']
                : null,
        );
    }
}
