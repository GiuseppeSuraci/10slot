<?php

namespace App\Enums;

enum DataSourceHealthStatus: string
{
    case Healthy = 'healthy';
    case Online = 'online';
    case Degraded = 'degraded';
    case Unavailable = 'unavailable';
    case ParseError = 'parse_error';
    case FormatChanged = 'format_changed';
}
