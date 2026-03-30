<?php

namespace App\Enums;

enum FeatureUsefulnessStatus: string
{
    case Running = 'running';
    case Completed = 'completed';
    case Failed = 'failed';
}
