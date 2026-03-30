<?php

namespace App\Enums;

enum ModelStage: string
{
    case Candidate = 'candidate';
    case Active = 'active';
    case Retired = 'retired';
}
