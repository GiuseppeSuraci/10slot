<?php

namespace App\Console\Commands;

use App\Services\Governance\ScheduledJobService;
use App\Services\Ingest\SourceSyncService;
use Illuminate\Console\Command;

class OfficialIncrementalSyncCommand extends Command
{
    protected $signature = 'tenlotto:official-incremental-sync {--force-run}';
    protected $description = 'Run incremental sync for today using official daily progressivo for configured official data sources.';

    public function handle(SourceSyncService $sourceSyncService, ScheduledJobService $scheduledJobService): int
    {
        if (! $this->option('force-run') && ! $scheduledJobService->canRun('official_incremental_sync')) {
            $this->warn('Scheduled job official_incremental_sync is disabled.');

            return self::SUCCESS;
        }

        $sourceSyncService->syncActiveOfficialSources((bool) $this->option('force-run'));
        $this->info('Official incremental sync executed.');

        return self::SUCCESS;
    }
}
