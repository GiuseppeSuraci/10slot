<?php

namespace App\Console\Commands;

use App\Services\Governance\DriftMonitoringService;
use App\Services\Governance\ScheduledJobService;
use Illuminate\Console\Command;

class AnalyzeActiveDriftCommand extends Command
{
    protected $signature = 'tenlotto:analyze-active-drift {--force-run}';
    protected $description = 'Run advanced drift analysis for the active model.';

    public function handle(DriftMonitoringService $driftMonitoringService, ScheduledJobService $scheduledJobService): int
    {
        if (! $this->option('force-run') && ! $scheduledJobService->canRun('active_drift_analysis')) {
            $this->warn('Scheduled job active_drift_analysis is disabled.');

            return self::SUCCESS;
        }

        try {
            $driftMonitoringService->analyzeActive();
            $this->info('Active drift analysis executed.');
        } catch (\Throwable $throwable) {
            $this->warn($throwable->getMessage());
        }

        return self::SUCCESS;
    }
}
