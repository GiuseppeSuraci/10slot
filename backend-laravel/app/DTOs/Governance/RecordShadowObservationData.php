<?php

namespace App\DTOs\Governance;

final readonly class RecordShadowObservationData
{
    /**
     * @param array<string, mixed> $activePayloadJson
     * @param array<string, mixed> $candidatePayloadJson
     * @param array<string, mixed>|null $comparisonJson
     */
    public function __construct(
        public ?int $observedDrawId,
        public array $activePayloadJson,
        public array $candidatePayloadJson,
        public ?array $comparisonJson,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function fromArray(array $payload): self
    {
        return new self(
            observedDrawId: isset($payload['observed_draw_id']) ? (int) $payload['observed_draw_id'] : null,
            activePayloadJson: (array) $payload['active_payload_json'],
            candidatePayloadJson: (array) $payload['candidate_payload_json'],
            comparisonJson: isset($payload['comparison_json']) ? (array) $payload['comparison_json'] : null,
        );
    }
}
