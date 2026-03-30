<?php

namespace App\Enums;

enum ImprovementClassification: string
{
    case StableImprovement = 'stable_improvement';
    case NoisyImprovement = 'noisy_improvement';
    case NoMeaningfulChange = 'no_meaningful_change';
    case Regression = 'regression';
}
