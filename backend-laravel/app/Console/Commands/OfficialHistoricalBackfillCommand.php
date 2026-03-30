<?php

namespace App\Console\Commands;

use App\Models\DataSource;
use App\Services\Governance\ScheduledJobService;
use App\Services\Ingest\SourceSyncService;
use Illuminate\Console\Command;

class OfficialHistoricalBackfillCommand extends Command
{
    protected $signature = 'tenlotto:official-historical-backfill {--force-run}';
    protected $description = 'Backfill official historical 10eLotto draws by scanning backward day-by-day until the source stops returning valid data.';

    public function handle(SourceSyncService $sourceSyncService, ScheduledJobService $scheduledJobService): int
    {
        if (! $this->option('force-run') && ! $scheduledJobService->canRun('official_historical_backfill')) {
            $this->warn('Scheduled job official_historical_backfill is disabled.');

            return self::SUCCESS;
        }

        $sources = DataSource::query()
            ->where('is_active', true)
            ->whereIn('source_type', ['official', 'official_http_json', 'official_web_json'])
            ->get();

        foreach ($sources as $source) {
            $result = $sourceSyncService->backfillHistoricalUntilUnavailable($source->id, [
                'origin' => 'scheduled_official_historical_backfill',
            ]);

            $this->info(sprintf(
                'Historical backfill completed for %s: scanned=%d inserted=%d stop=%s',
                $source->code,
                $result['days_scanned'] ?? 0,
                $result['inserted_total'] ?? 0,
                $result['stop_reason'] ?? 'unknown',
            ));
        }

        return self::SUCCESS;
    }
}
