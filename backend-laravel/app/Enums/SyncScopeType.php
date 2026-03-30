<?php

namespace App\Enums;

enum SyncScopeType: string
{
    case Historical = 'historical';
    case Incremental = 'incremental';
    case Probe = 'probe';
    case Gap = 'gap';
}
