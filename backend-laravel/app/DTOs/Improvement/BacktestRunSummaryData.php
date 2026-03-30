<?php

namespace App\DTOs\Improvement;

class BacktestRunSummaryData
{
    /**
     * @param  array<string, mixed>  $metrics
     * @param  array<int, string>  $healthFlags
     */
    public function __construct(
        public readonly string $runId,
        public readonly string $status,
        public readonly string $classification,
        public readonly array $metrics,
        public readonly array $healthFlags,
    ) {
    }
}
