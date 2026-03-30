<?php

namespace App\Enums;

enum ActiveModelState: string
{
    case Active = 'active';
    case Inactive = 'inactive';
    case Retired = 'retired';
}
