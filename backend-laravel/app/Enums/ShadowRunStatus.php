<?php

namespace App\Enums;

enum ShadowRunStatus: string
{
    case Active = 'active';
    case Completed = 'completed';
    case Failed = 'failed';
}
