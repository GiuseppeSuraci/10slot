<?php

namespace App\Enums;

enum HousekeepingRunStatus: string
{
    case Running = 'running';
    case Completed = 'completed';
    case Failed = 'failed';
}
