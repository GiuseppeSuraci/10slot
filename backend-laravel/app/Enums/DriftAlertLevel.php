<?php

namespace App\Enums;

enum DriftAlertLevel: string
{
    case Info = 'info';
    case Warning = 'warning';
    case Critical = 'critical';
}
