<?php

namespace App\Enums;

enum MonitorStatus: string
{
    case Open = 'open';
    case Resolved = 'resolved';
}
