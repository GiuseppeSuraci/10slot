<?php

namespace App\Enums;

enum ScheduledJobStatus: string
{
    case Completed = 'completed';
    case Failed = 'failed';
    case Skipped = 'skipped';
}
