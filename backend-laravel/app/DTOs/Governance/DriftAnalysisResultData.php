<?php

namespace App\DTOs\Governance;

final readonly class DriftAnalysisResultData
{
    /**
     * @param array<string, mixed> $observedMetrics
     * @param array<string, mixed> $baselineMetrics
     * @param array<string, mixed> $delta
     * @param array<string, mixed> $recommendation
     */
    public function __construct(
        public string $alertLevel,
        public string $alertType,
        public array $observedMetrics,
        public array $baselineMetrics,
        public array $delta,
        public array $recommendation,
        public float $degradationScore,
    ) {
    }
}
