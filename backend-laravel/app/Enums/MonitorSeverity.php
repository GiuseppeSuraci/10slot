<?php

namespace App\Enums;

enum MonitorSeverity: string
{
    case Info = 'info';
    case Warning = 'warning';
    case Critical = 'critical';
}
