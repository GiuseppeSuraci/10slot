<?php

namespace App\DTOs\Governance;

class AutoPromotionDecisionData
{
    /**
     * @param array<string, mixed> $guardRailResults
     */
    public function __construct(
        public readonly bool $allowed,
        public readonly string $reason,
        public readonly array $guardRailResults,
    ) {
    }
}
