<?php

namespace App\Enums;

enum CalibrationRunStatus: string
{
    case Running = 'running';
    case Completed = 'completed';
    case Failed = 'failed';
}
