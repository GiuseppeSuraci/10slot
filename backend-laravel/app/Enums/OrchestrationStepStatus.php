<?php

namespace App\Enums;

enum OrchestrationStepStatus: string
{
    case Running = 'running';
    case Completed = 'completed';
    case Failed = 'failed';
    case Skipped = 'skipped';
}
