<?php

namespace App\Services\Governance;

use App\Enums\DriftAlertStatus;
use App\Enums\AutoActionType;
use App\Repositories\ActiveModelRegistryRepository;
use App\Repositories\DriftAlertRepository;
use App\Services\AuditLogService;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DriftMonitoringService
{
    public function __construct(
        private readonly ActiveModelRegistryRepository $activeModelRegistryRepository,
        private readonly DriftAlertRepository $driftAlertRepository,
        private readonly DriftAnalysisService $driftAnalysisService,
        private readonly DriftRecommendationService $driftRecommendationService,
        private readonly AutoActionService $autoActionService,
        private readonly AuditLogService $auditLogService,
    ) {
    }

    public function analyzeActive()
    {
        $active = $this->activeModelRegistryRepository->current();
        if ($active === null) {
            throw ValidationException::withMessages(['active_model' => 'No active model available for drift analysis.']);
        }

        $result = $this->driftAnalysisService->analyze($active);
        $recommendation = $this->driftRecommendationService->recommend($result->alertLevel, $result->delta);

        $alert = $this->driftAlertRepository->create([
            'id' => (string) Str::uuid(),
            'active_model_registry_id' => $active->id,
            'alert_level' => $result->alertLevel,
            'alert_type' => $result->alertType,
            'observed_metrics_json' => $result->observedMetrics,
            'baseline_metrics_json' => $result->baselineMetrics,
            'delta_json' => array_merge($result->delta, ['degradation_score' => $result->degradationScore]),
            'recommendation_json' => $recommendation,
            'status' => DriftAlertStatus::Open->value,
        ]);

        $this->auditLogService->log(
            action: 'drift_analysis.executed',
            entityType: 'active_model_registry',
            entityId: $active->id,
            after: $alert->toArray(),
        );

        $this->autoActionService->completed(
            AutoActionType::DriftAnalysis->value,
            'Advanced drift analysis executed.',
            $active->modelRegistry,
            $active->modelRegistry?->candidateEvaluation,
            orchestrationRun: null,
            context: ['drift_alert_id' => $alert->id, 'alert_level' => $alert->alert_level],
        );

        return [
            'active_model' => $active->fresh(['modelRegistry.trainingRun']),
            'drift_alert' => $alert->fresh('activeModelRegistry.modelRegistry.trainingRun'),
        ];
    }
}
