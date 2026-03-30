<?php

namespace App\DTOs\Governance;

class CandidateEvaluationResultData
{
    /**
     * @param  array<string, mixed>  $gates
     * @param  array<string, mixed>  $summary
     */
    public function __construct(
        public readonly string $evaluationStatus,
        public readonly float $governanceScore,
        public readonly float $promotableScore,
        public readonly float $stabilityScore,
        public readonly float $benchmarkScore,
        public readonly float $confidenceScore,
        public readonly string $decisionHint,
        public readonly ?string $decisionReason,
        public readonly array $gates,
        public readonly array $summary,
    ) {
    }
}
