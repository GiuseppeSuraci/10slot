<?php

namespace App\Enums;

enum FeatureRecommendationType: string
{
    case Strong = 'strong';
    case Useful = 'useful';
    case Weak = 'weak';
    case Redundant = 'redundant';
    case Review = 'review';
}
