<?php

namespace App\Services\Governance;

use App\DTOs\Governance\HousekeepingRequestData;
use App\DTOs\Governance\RunOrchestrationData;
use App\DTOs\Governance\ScheduledJobUpdateData;
use App\Enums\ScheduledJobStatus;
use App\Repositories\ScheduledJobRegistryRepository;
use App\Services\AuditLogService;
use App\Services\Ingest\BackfillService;
use App\Services\Ingest\SourceHealthService;
use App\Services\Ingest\SourceSyncService;
use App\Repositories\DataSourceRepository;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;

class ScheduledJobService
{
    public function __construct(
        private readonly ScheduledJobRegistryRepository $scheduledJobRegistryRepository,
        private readonly ContinuousOrchestrationService $continuousOrchestrationService,
        private readonly ScheduledEvaluationService $scheduledEvaluationService,
        private readonly DriftMonitoringService $driftMonitoringService,
        private readonly HousekeepingService $housekeepingService,
        private readonly SourceSyncService $sourceSyncService,
        private readonly SourceHealthService $sourceHealthService,
        private readonly BackfillService $backfillService,
        private readonly DataSourceRepository $dataSourceRepository,
        private readonly AuditLogService $auditLogService,
    ) {
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function defaults(): array
    {
        return [
            'continuous_evaluation_cycle' => [
                'title' => 'Continuous Evaluation Cycle',
                'description' => 'Runs the full continuous improvement cycle.',
                'schedule_expression' => '*/15 * * * *',
            ],
            'candidate_evaluation_refresh' => [
                'title' => 'Candidate Evaluation Refresh',
                'description' => 'Refreshes candidate evaluations and governance state.',
                'schedule_expression' => '0 * * * *',
            ],
            'shadow_review' => [
                'title' => 'Shadow Review',
                'description' => 'Reviews shadow runs and readiness hints.',
                'schedule_expression' => '15 * * * *',
            ],
            'active_drift_analysis' => [
                'title' => 'Active Drift Analysis',
                'description' => 'Runs advanced drift analysis for the active model.',
                'schedule_expression' => '30 * * * *',
            ],
            'housekeeping' => [
                'title' => 'Housekeeping',
                'description' => 'Prunes old operational logs and noncritical artifacts.',
                'schedule_expression' => '30 3 * * *',
            ],
            'official_incremental_sync' => [
                'title' => 'Official Incremental Sync',
                'description' => 'Runs official 10eLotto incremental sync for today using the official daily progressivo every 2 minutes.',
                'schedule_expression' => '*/2 * * * *',
            ],
            'source_health_check' => [
                'title' => 'Source Health Check',
                'description' => 'Checks health of registered official data sources.',
                'schedule_expression' => '10 * * * *',
            ],
            'gap_backfill_review' => [
                'title' => 'Gap Backfill Review',
                'description' => 'Reviews open source gaps and prepares targeted backfills.',
                'schedule_expression' => '45 * * * *',
            ],
            'official_historical_backfill' => [
                'title' => 'Official Historical Backfill',
                'description' => 'Scans backward day-by-day and imports older official draws until the source stops returning valid history.',
                'schedule_expression' => '20 4 * * *',
                'default_enabled' => false,
            ],
        ];
    }

    public function all()
    {
        $this->ensureDefaults();

        return $this->scheduledJobRegistryRepository->all();
    }

    public function ensureDefaults(): void
    {
        foreach ($this->defaults() as $jobKey => $job) {
            $existing = null;
            try {
                $existing = $this->scheduledJobRegistryRepository->findByKeyOrFail($jobKey);
            } catch (\Throwable) {
            }

            $this->scheduledJobRegistryRepository->upsert($jobKey, [
                'id' => $existing?->id ?? (string) Str::uuid(),
                'title' => $existing?->title ?? $job['title'],
                'description' => $existing?->description ?? $job['description'],
                'schedule_expression' => $this->resolveScheduleExpression($jobKey, $existing?->schedule_expression, $job['schedule_expression']),
                'is_enabled' => $existing?->is_enabled ?? ($job['default_enabled'] ?? true),
                'next_run_at' => $existing?->next_run_at ?? $this->estimateNextRun($job['schedule_expression']),
            ]);
        }
    }

    public function update(string $jobKey, ScheduledJobUpdateData $data)
    {
        $this->ensureDefaults();
        $job = $this->scheduledJobRegistryRepository->findByKeyOrFail($jobKey);
        $before = $job->toArray();

        $job->forceFill([
            'is_enabled' => $data->isEnabled,
            'schedule_expression' => $data->scheduleExpression ?? $job->schedule_expression,
            'title' => $data->title ?? $job->title,
            'description' => $data->description ?? $job->description,
            'next_run_at' => $this->estimateNextRun($data->scheduleExpression ?? $job->schedule_expression),
        ])->save();

        $this->auditLogService->log(
            action: 'scheduled_job.updated',
            entityType: 'scheduled_job_registry',
            entityId: $job->id,
            before: $before,
            after: $job->toArray(),
        );

        return $job->fresh();
    }

    /**
     * @return array<string, mixed>
     */
    public function runNow(string $jobKey, string $triggeredBy = 'manual_api', bool $force = true): array
    {
        $this->ensureDefaults();
        $job = $this->scheduledJobRegistryRepository->findByKeyOrFail($jobKey);

        if (! $job->is_enabled && ! $force) {
            $job->forceFill([
                'last_run_at' => now(),
                'last_status' => ScheduledJobStatus::Skipped->value,
                'last_summary_json' => ['reason' => 'Job disabled.'],
            ])->save();

            return [
                'job' => $job->fresh(),
                'result' => ['status' => 'skipped', 'reason' => 'Job disabled.'],
            ];
        }

        $result = match ($jobKey) {
            'continuous_evaluation_cycle' => $this->continuousOrchestrationService->runCycle(new RunOrchestrationData('continuous_evaluation_cycle', $triggeredBy)),
            'candidate_evaluation_refresh' => $this->scheduledEvaluationService->refreshCandidates(),
            'shadow_review' => $this->scheduledEvaluationService->reviewShadowRuns(),
            'active_drift_analysis' => $this->driftMonitoringService->analyzeActive(),
            'housekeeping' => $this->housekeepingService->run(new HousekeepingRequestData('scheduled_job')),
            'official_incremental_sync' => $this->sourceSyncService->syncActiveOfficialSources($force),
            'source_health_check' => $this->runSourceHealthChecks(),
            'gap_backfill_review' => $this->sourceSyncService->reviewOpenGaps(),
            'official_historical_backfill' => $this->runHistoricalBackfill(),
            default => throw ValidationException::withMessages(['job_key' => 'Unsupported scheduled job.']),
        };

        $job->forceFill([
            'last_run_at' => now(),
            'last_status' => ScheduledJobStatus::Completed->value,
            'last_summary_json' => is_array($result) ? $result : ['status' => 'completed'],
            'next_run_at' => $this->estimateNextRun($job->schedule_expression),
        ])->save();

        $this->auditLogService->log(
            action: 'scheduled_job.run_now',
            entityType: 'scheduled_job_registry',
            entityId: $job->id,
            after: $job->toArray(),
            context: ['triggered_by' => $triggeredBy],
        );

        return [
            'job' => $job->fresh(),
            'result' => $result,
        ];
    }

    public function canRun(string $jobKey): bool
    {
        $this->ensureDefaults();

        return $this->scheduledJobRegistryRepository->findByKeyOrFail($jobKey)->is_enabled;
    }

    private function estimateNextRun(string $expression): CarbonImmutable
    {
        $now = CarbonImmutable::now();

        return match ($expression) {
            '*/2 * * * *' => $now->addMinutes(2),
            '*/5 * * * *' => $now->addMinutes(5),
            '*/15 * * * *' => $now->addMinutes(15),
            '0 * * * *' => $now->addHour()->startOfHour(),
            '15 * * * *' => $now->addHour()->startOfHour()->addMinutes(15),
            '30 * * * *' => $now->addHour()->startOfHour()->addMinutes(30),
            '10 * * * *' => $now->addHour()->startOfHour()->addMinutes(10),
            '45 * * * *' => $now->addHour()->startOfHour()->addMinutes(45),
            '30 3 * * *' => $now->addDay()->setTime(3, 30),
            '20 4 * * *' => $now->addDay()->setTime(4, 20),
            default => $now->addHour(),
        };
    }

    private function resolveScheduleExpression(string $jobKey, ?string $existingExpression, string $defaultExpression): string
    {
        if ($existingExpression === null) {
            return $defaultExpression;
        }

        if ($jobKey === 'official_incremental_sync' && in_array($existingExpression, ['*/15 * * * *', '*/5 * * * *'], true)) {
            return $defaultExpression;
        }

        return $existingExpression;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function runSourceHealthChecks(): array
    {
        return $this->dataSourceRepository->allActive()
            ->filter(fn ($source) => in_array($source->source_type, ['official', 'official_http_json', 'official_web_json'], true))
            ->map(fn ($source) => $this->sourceHealthService->check($source)->toArray())
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function runHistoricalBackfill(): array
    {
        return $this->dataSourceRepository->allActive()
            ->filter(fn ($source) => in_array($source->source_type, ['official', 'official_http_json', 'official_web_json'], true))
            ->map(fn ($source) => $this->sourceSyncService->backfillHistoricalUntilUnavailable($source->id, [
                'origin' => 'scheduled_official_historical_backfill',
            ]))
            ->values()
            ->all();
    }
}
