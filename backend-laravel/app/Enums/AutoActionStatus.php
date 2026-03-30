<?php

namespace App\Enums;

enum AutoActionStatus: string
{
    case Completed = 'completed';
    case Skipped = 'skipped';
    case Failed = 'failed';
}
