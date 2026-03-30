<?php

namespace App\Services\Governance;

use App\Enums\GovernanceActionType;
use App\Enums\MonitorSeverity;
use App\Enums\MonitorStatus;
use App\Repositories\ActiveModelRegistryRepository;
use App\Repositories\ActiveMonitorEventRepository;
use App\Repositories\ModelRegistryRepository;
use App\Repositories\PerformanceSnapshotRepository;
use App\Repositories\RunReportRepository;
use App\Services\AuditLogService;
use Illuminate\Support\Str;

class ActiveMonitoringService
{
    public function __construct(
        private readonly ActiveModelRegistryRepository $activeModelRegistryRepository,
        private readonly ActiveMonitorEventRepository $activeMonitorEventRepository,
        private readonly ModelRegistryRepository $modelRegistryRepository,
        private readonly PerformanceSnapshotRepository $performanceSnapshotRepository,
        private readonly RunReportRepository $runReportRepository,
        private readonly GovernanceActionService $governanceActionService,
        private readonly AuditLogService $auditLogService,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function dashboard(): array
    {
        $active = $this->activeModelRegistryRepository->current();
        if ($active === null) {
            return [
                'active_model' => null,
                'latest_monitor_event' => null,
                'monitor_health_summary' => ['status' => 'no_active_model'],
                'recent_related_snapshots' => [],
            ];
        }

        $event = $this->captureCurrentState();

        return [
            'active_model' => $active->fresh(['modelRegistry.trainingRun']),
            'latest_monitor_event' => $event,
            'monitor_health_summary' => $event?->summary_json ?? ['status' => 'unavailable'],
            'recent_related_snapshots' => $this->performanceSnapshotRepository->latestTrend('backtest', 5)->values(),
        ];
    }

    public function captureCurrentState()
    {
        $active = $this->activeModelRegistryRepository->current();
        if ($active === null) {
            return null;
        }

        $model = $active->modelRegistry;
        $latestBacktest = $this->modelRegistryRepository->latestBacktestForModel($model);
        $latestImprovementEvent = $latestBacktest?->improvementEvents->sortByDesc('created_at')->first();
        $latestReport = $latestBacktest ? $this->runReportRepository->findForRun('backtest', $latestBacktest->id) : null;
        $healthFlags = $latestReport?->summary_json['health_flags']
            ?? $latestImprovementEvent?->summary_json['health_flags']
            ?? [];

        $severity = MonitorSeverity::Info->value;
        if (($latestImprovementEvent?->event_type ?? null) === 'regression') {
            $severity = MonitorSeverity::Critical->value;
        } elseif (in_array('weak_signal', $healthFlags, true) || in_array('benchmark_weakness', $healthFlags, true)) {
            $severity = MonitorSeverity::Warning->value;
        }

        $summary = [
            'active_model_registry_id' => $active->id,
            'model_registry_id' => $model->id,
            'model_name' => $model->model_name,
            'severity' => $severity,
            'latest_improvement_classification' => $latestImprovementEvent?->event_type,
            'health_flags' => $healthFlags,
            'latest_backtest_run_id' => $latestBacktest?->id,
        ];

        $event = $this->activeMonitorEventRepository->create([
            'id' => (string) Str::uuid(),
            'active_model_registry_id' => $active->id,
            'monitor_type' => 'active_health_snapshot',
            'severity' => $severity,
            'summary_json' => $summary,
            'status' => MonitorStatus::Open->value,
            'observed_at' => now(),
        ]);

        $this->governanceActionService->log(
            GovernanceActionType::MonitorEvent->value,
            $model,
            $model->candidateEvaluation,
            'Active monitoring event generated.',
            null,
            $event->toArray(),
        );

        $this->auditLogService->log(
            action: 'active_monitor.event_generated',
            entityType: 'active_model_registry',
            entityId: $active->id,
            after: $event->toArray(),
        );

        return $event->fresh(['activeModelRegistry.modelRegistry.trainingRun']);
    }
}
