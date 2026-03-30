<?php

namespace App\Console\Commands;

use App\Services\Governance\ScheduledEvaluationService;
use App\Services\Governance\ScheduledJobService;
use Illuminate\Console\Command;

class EvaluateCandidatesCommand extends Command
{
    protected $signature = 'tenlotto:evaluate-candidates {--force-run}';
    protected $description = 'Refresh candidate evaluations.';

    public function handle(ScheduledEvaluationService $scheduledEvaluationService, ScheduledJobService $scheduledJobService): int
    {
        if (! $this->option('force-run') && ! $scheduledJobService->canRun('candidate_evaluation_refresh')) {
            $this->warn('Scheduled job candidate_evaluation_refresh is disabled.');

            return self::SUCCESS;
        }

        $scheduledEvaluationService->refreshCandidates();
        $this->info('Candidate evaluations refreshed.');

        return self::SUCCESS;
    }
}
