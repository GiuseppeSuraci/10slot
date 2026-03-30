<?php

namespace App\Console\Commands;

use App\Services\Governance\ScheduledEvaluationService;
use App\Services\Governance\ScheduledJobService;
use Illuminate\Console\Command;

class ReviewShadowRunsCommand extends Command
{
    protected $signature = 'tenlotto:review-shadow-runs {--force-run}';
    protected $description = 'Review shadow runs and readiness hints.';

    public function handle(ScheduledEvaluationService $scheduledEvaluationService, ScheduledJobService $scheduledJobService): int
    {
        if (! $this->option('force-run') && ! $scheduledJobService->canRun('shadow_review')) {
            $this->warn('Scheduled job shadow_review is disabled.');

            return self::SUCCESS;
        }

        $scheduledEvaluationService->reviewShadowRuns();
        $this->info('Shadow runs reviewed.');

        return self::SUCCESS;
    }
}
