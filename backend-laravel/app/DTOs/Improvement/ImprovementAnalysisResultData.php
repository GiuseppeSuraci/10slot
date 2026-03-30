<?php

namespace App\DTOs\Improvement;

use App\Models\ImprovementEvent;
use App\Models\RunComparison;
use App\Models\RunReport;

class ImprovementAnalysisResultData
{
    public function __construct(
        public readonly RunComparison $comparison,
        public readonly ImprovementEvent $event,
        public readonly RunReport $report,
    ) {
    }
}
