<?php

namespace App\Console\Commands;

use App\Repositories\DataSourceRepository;
use App\Services\Governance\ScheduledJobService;
use App\Services\Ingest\SourceHealthService;
use Illuminate\Console\Command;

class SourceHealthCheckCommand extends Command
{
    protected $signature = 'tenlotto:source-health-check {--force-run}';
    protected $description = 'Run health checks for configured official data sources.';

    public function handle(
        DataSourceRepository $dataSourceRepository,
        SourceHealthService $sourceHealthService,
        ScheduledJobService $scheduledJobService,
    ): int {
        if (! $this->option('force-run') && ! $scheduledJobService->canRun('source_health_check')) {
            $this->warn('Scheduled job source_health_check is disabled.');

            return self::SUCCESS;
        }

        $dataSourceRepository->allActive()
            ->filter(fn ($source) => in_array($source->source_type, ['official', 'official_http_json', 'official_web_json'], true))
            ->each(fn ($source) => $sourceHealthService->check($source));

        $this->info('Source health checks executed.');

        return self::SUCCESS;
    }
}
