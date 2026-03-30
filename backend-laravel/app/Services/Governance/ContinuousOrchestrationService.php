<?php

namespace App\Services\Governance;

use App\DTOs\Governance\HousekeepingRequestData;
use App\DTOs\Governance\RunOrchestrationData;
use App\Enums\OrchestrationRunStatus;
use App\Enums\OrchestrationStepStatus;
use App\Repositories\ActiveModelRegistryRepository;
use App\Repositories\AutoActionEventRepository;
use App\Repositories\DriftAlertRepository;
use App\Repositories\OrchestrationRunRepository;
use App\Repositories\ScheduledJobRegistryRepository;
use App\Services\Ingest\SourceSyncService;

class ContinuousOrchestrationService
{
    public function __construct(
        private readonly OrchestrationLogService $orchestrationLogService,
        private readonly ScheduledEvaluationService $scheduledEvaluationService,
        private readonly DriftMonitoringService $driftMonitoringService,
        private readonly AutoPromotionService $autoPromotionService,
        private readonly HousekeepingService $housekeepingService,
        private readonly SourceSyncService $sourceSyncService,
        private readonly SystemModeService $systemModeService,
        private readonly ScheduledJobRegistryRepository $scheduledJobRegistryRepository,
        private readonly AutoActionEventRepository $autoActionEventRepository,
        private readonly ActiveModelRegistryRepository $activeModelRegistryRepository,
        private readonly DriftAlertRepository $driftAlertRepository,
        private readonly OrchestrationRunRepository $orchestrationRunRepository,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function runCycle(RunOrchestrationData $data): array
    {
        $run = $this->orchestrationLogService->startRun(
            $data->orchestrationType,
            $data->triggeredBy,
            $data->triggerContext,
        );

        $results = [];
        $errors = [];

        foreach ([
            'official_incremental_sync' => fn () => $this->safeOfficialIncrementalSync(),
            'refresh_candidates' => fn () => $this->scheduledEvaluationService->refreshCandidates($run),
            'review_shadow_runs' => fn () => $this->scheduledEvaluationService->reviewShadowRuns($run),
            'auto_open_approval_requests' => fn () => $this->scheduledEvaluationService->autoOpenApprovalRequests($run),
            'analyze_active_drift' => fn () => $this->safeDrift($run),
            'auto_promote_if_allowed' => fn () => $this->autoPromotionService->attempt($run),
            'housekeeping' => fn () => $this->housekeepingService->run(new HousekeepingRequestData('orchestration_cycle'), $run),
        ] as $stepKey => $callback) {
            $step = $this->orchestrationLogService->startStep($run, $stepKey);

            try {
                $result = $callback();
                $results[$stepKey] = $result;
                $this->orchestrationLogService->completeStep($step, OrchestrationStepStatus::Completed->value, is_array($result) ? $result : ['status' => 'completed']);
            } catch (\Throwable $throwable) {
                $errors[$stepKey] = $throwable->getMessage();
                $this->orchestrationLogService->completeStep($step, OrchestrationStepStatus::Failed->value, null, $throwable->getMessage());
            }
        }

        $summary = [
            'step_count' => 7,
            'completed_steps' => count($results),
            'failed_steps' => count($errors),
            'results' => $results,
        ];

        $status = empty($errors)
            ? OrchestrationRunStatus::Completed->value
            : OrchestrationRunStatus::CompletedWithErrors->value;

        $completedRun = $this->orchestrationLogService->completeRun(
            $run,
            $status,
            $summary,
            empty($errors) ? null : json_encode($errors, JSON_THROW_ON_ERROR),
        );

        return [
            'run' => $completedRun,
            'steps' => $completedRun->steps,
            'auto_actions' => $completedRun->autoActions,
            'summary' => $summary,
            'errors' => $errors,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function status(): array
    {
        $latestRun = $this->orchestrationRunRepository->latest();

        return [
            'system_mode' => $this->systemModeService->current(),
            'enabled_jobs' => $this->scheduledJobRegistryRepository->enabled()->values(),
            'latest_orchestration_run' => $latestRun ?? $this->orchestrationRunRepository->latest(),
            'latest_auto_actions' => $this->autoActionEventRepository->latest(),
            'active_model' => $this->activeModelRegistryRepository->current()?->load('modelRegistry.trainingRun'),
            'latest_drift_alert' => $this->driftAlertRepository->paginate(1)->items()[0] ?? null,
            'latest_source_sync_run' => \App\Models\SourceSyncRun::query()->latest('started_at')->first(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function safeDrift($run): array
    {
        try {
            return $this->driftMonitoringService->analyzeActive();
        } catch (\Throwable $throwable) {
            return [
                'status' => 'skipped',
                'reason' => $throwable->getMessage(),
                'orchestration_run_id' => $run->id,
            ];
        }
    }

    /**
     * @return array<string, mixed>|array<int, array<string, mixed>>
     */
    private function safeOfficialIncrementalSync(): array
    {
        try {
            return $this->sourceSyncService->syncActiveOfficialSources();
        } catch (\Throwable $throwable) {
            return [
                'status' => 'skipped',
                'reason' => $throwable->getMessage(),
            ];
        }
    }
}
