<?php

namespace App\Enums;

enum DataQualityIssueType: string
{
    case DrawCount = 'draw_count_check';
    case Range = 'range_check';
    case Uniqueness = 'uniqueness_check';
    case TemporalOrder = 'temporal_order_check';
    case Gap = 'gap_detection';
    case Duplicate = 'duplicate_check';
    case Payload = 'source_payload_check';
    case ParseFailure = 'parse_failure';
    case FormatChanged = 'format_changed';
}
