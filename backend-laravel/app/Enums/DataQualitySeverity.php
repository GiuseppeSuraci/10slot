<?php

namespace App\Enums;

enum DataQualitySeverity: string
{
    case Info = 'info';
    case Warning = 'warning';
    case Critical = 'critical';
}
