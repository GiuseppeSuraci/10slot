<?php

namespace App\DTOs\Governance;

final readonly class PromotionWorkflowDecisionData
{
    public function __construct(
        public bool $promotionReady,
        public ?string $decisionReason,
    ) {
    }
}
