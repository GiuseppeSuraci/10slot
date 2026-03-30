<?php

namespace App\Enums;

enum RollbackTriggerType: string
{
    case Manual = 'manual';
    case Assisted = 'assisted';
    case Monitoring = 'monitoring';
}
