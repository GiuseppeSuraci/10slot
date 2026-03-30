<?php

namespace App\Enums;

enum BenchmarkStatus: string
{
    case Active = 'active';
    case Archived = 'archived';
}
