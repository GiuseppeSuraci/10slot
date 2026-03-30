<?php

namespace App\Console\Commands;

use App\Services\Governance\ScheduledJobService;
use App\Services\Ingest\SourceSyncService;
use Illuminate\Console\Command;

class GapBackfillReviewCommand extends Command
{
    protected $signature = 'tenlotto:gap-backfill-review {--force-run}';
    protected $description = 'Review detected source gaps and prepare gap backfill candidates.';

    public function handle(SourceSyncService $sourceSyncService, ScheduledJobService $scheduledJobService): int
    {
        if (! $this->option('force-run') && ! $scheduledJobService->canRun('gap_backfill_review')) {
            $this->warn('Scheduled job gap_backfill_review is disabled.');

            return self::SUCCESS;
        }

        $sourceSyncService->reviewOpenGaps();
        $this->info('Gap backfill review executed.');

        return self::SUCCESS;
    }
}
