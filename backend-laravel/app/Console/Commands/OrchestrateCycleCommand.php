<?php

namespace App\Console\Commands;

use App\DTOs\Governance\RunOrchestrationData;
use App\Services\Governance\ContinuousOrchestrationService;
use App\Services\Governance\ScheduledJobService;
use Illuminate\Console\Command;

class OrchestrateCycleCommand extends Command
{
    protected $signature = 'tenlotto:orchestrate-cycle {--force-run}';
    protected $description = 'Run the continuous evaluation orchestration cycle.';

    public function handle(ContinuousOrchestrationService $continuousOrchestrationService, ScheduledJobService $scheduledJobService): int
    {
        if (! $this->option('force-run') && ! $scheduledJobService->canRun('continuous_evaluation_cycle')) {
            $this->warn('Scheduled job continuous_evaluation_cycle is disabled.');

            return self::SUCCESS;
        }

        $continuousOrchestrationService->runCycle(new RunOrchestrationData('continuous_evaluation_cycle', 'scheduler'));
        $this->info('Continuous orchestration cycle executed.');

        return self::SUCCESS;
    }
}
