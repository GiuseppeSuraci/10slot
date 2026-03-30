<?php

namespace App\Console\Commands;

use App\DTOs\Governance\HousekeepingRequestData;
use App\Services\Governance\HousekeepingService;
use App\Services\Governance\ScheduledJobService;
use Illuminate\Console\Command;

class HousekeepingCommand extends Command
{
    protected $signature = 'tenlotto:housekeeping {--force-run}';
    protected $description = 'Run safe housekeeping and retention policies.';

    public function handle(HousekeepingService $housekeepingService, ScheduledJobService $scheduledJobService): int
    {
        if (! $this->option('force-run') && ! $scheduledJobService->canRun('housekeeping')) {
            $this->warn('Scheduled job housekeeping is disabled.');

            return self::SUCCESS;
        }

        $housekeepingService->run(new HousekeepingRequestData('scheduler'));
        $this->info('Housekeeping executed.');

        return self::SUCCESS;
    }
}
