<?php

namespace App\Enums;

enum ComparisonScopeType: string
{
    case PreviousComparable = 'previous_comparable';
    case ExplicitRun = 'explicit_run';
    case BestHistorical = 'best_historical';
}
