<?php

namespace App\Enums;

enum SyncType: string
{
    case HistoricalBackfill = 'historical_backfill';
    case IncrementalSync = 'incremental_sync';
    case LatestProbe = 'latest_probe';
    case GapBackfill = 'gap_backfill';
}
