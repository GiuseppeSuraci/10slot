<?php

namespace App\Services\Governance;

use App\DTOs\Governance\CreateShadowRunData;
use App\DTOs\Governance\RecordShadowObservationData;
use App\Enums\CandidateEvaluationStatus;
use App\Enums\GovernanceActionType;
use App\Enums\ShadowRunStatus;
use App\Models\ShadowRun;
use App\Repositories\ActiveModelRegistryRepository;
use App\Repositories\CandidateEvaluationRepository;
use App\Repositories\ModelRegistryRepository;
use App\Repositories\ShadowObservationRepository;
use App\Repositories\ShadowRunRepository;
use App\Services\AuditLogService;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ShadowModeService
{
    public function __construct(
        private readonly ShadowRunRepository $shadowRunRepository,
        private readonly ShadowObservationRepository $shadowObservationRepository,
        private readonly ModelRegistryRepository $modelRegistryRepository,
        private readonly CandidateEvaluationRepository $candidateEvaluationRepository,
        private readonly ActiveModelRegistryRepository $activeModelRegistryRepository,
        private readonly GovernanceRulesService $governanceRulesService,
        private readonly GovernanceActionService $governanceActionService,
        private readonly ShadowComparisonService $shadowComparisonService,
        private readonly AuditLogService $auditLogService,
        private readonly PromotionWorkflowService $promotionWorkflowService,
    ) {
    }

    public function create(CreateShadowRunData $data): ShadowRun
    {
        $model = $this->modelRegistryRepository->findForGovernanceOrFail($data->modelRegistryId);
        $evaluation = $this->candidateEvaluationRepository->findByModel($model->id) ?? app(CandidateEvaluationService::class)->evaluate($model->id);

        if (! in_array($evaluation->evaluation_status, [
            CandidateEvaluationStatus::Watchlist->value,
            CandidateEvaluationStatus::Promotable->value,
        ], true)) {
            throw ValidationException::withMessages([
                'model_registry_id' => 'Shadow mode requires a candidate with watchlist or promotable evaluation.',
            ]);
        }

        $activeModel = $this->activeModelRegistryRepository->current();
        $shadowRun = $this->shadowRunRepository->create([
            'id' => (string) Str::uuid(),
            'model_registry_id' => $model->id,
            'active_model_registry_id' => $activeModel?->id,
            'source_backtest_run_id' => $data->sourceBacktestRunId,
            'status' => ShadowRunStatus::Active->value,
            'shadow_start_ts' => now(),
            'observations_count' => 0,
            'performance_summary_json' => [
                'observations_count' => 0,
                'candidate_advantage_count' => 0,
                'active_advantage_count' => 0,
                'tie_count' => 0,
                'avg_candidate_delta' => 0,
                'confidence_trend' => 0,
                'decision_hint' => 'insufficient_observations',
            ],
            'benchmark_comparison_json' => [
                'candidate_evaluation_status' => $evaluation->evaluation_status,
                'latest_benchmark_score' => $evaluation->benchmark_score,
            ],
            'decision_hint' => 'insufficient_observations',
        ]);

        $this->governanceActionService->log(
            GovernanceActionType::ShadowCreate->value,
            $model,
            $evaluation,
            $data->reason,
            null,
            $shadowRun->toArray(),
        );

        $this->auditLogService->log(
            action: 'shadow_run.created',
            entityType: 'shadow_run',
            entityId: $shadowRun->id,
            after: $shadowRun->toArray(),
            context: ['model_registry_id' => $model->id],
        );

        $this->promotionWorkflowService->shadowEntered($model, $evaluation, $shadowRun);

        return $shadowRun->fresh(['modelRegistry.trainingRun', 'activeModelRegistry.modelRegistry', 'sourceBacktestRun']);
    }

    public function recordObservation(string $shadowRunId, RecordShadowObservationData $data): ShadowRun
    {
        $shadowRun = $this->shadowRunRepository->findOrFail($shadowRunId);
        $comparison = $this->shadowComparisonService->compare(
            $data->activePayloadJson,
            $data->candidatePayloadJson,
            $data->comparisonJson,
        );

        $observation = $this->shadowObservationRepository->create([
            'id' => (string) Str::uuid(),
            'shadow_run_id' => $shadowRun->id,
            'observed_draw_id' => $data->observedDrawId,
            'observed_at' => now(),
            'active_payload_json' => $data->activePayloadJson,
            'candidate_payload_json' => $data->candidatePayloadJson,
            'comparison_json' => $comparison,
        ]);

        $settings = $this->governanceRulesService->all();
        $shadowRun->load('observations');
        $summary = $this->shadowComparisonService->summarize($shadowRun->observations, $settings);

        $shadowRun->forceFill([
            'observations_count' => $summary['observations_count'],
            'performance_summary_json' => $summary,
            'decision_hint' => $summary['decision_hint'],
            'shadow_end_ts' => in_array($summary['decision_hint'], ['ready_for_approval', 'shadow_failed'], true) ? now() : null,
            'status' => in_array($summary['decision_hint'], ['ready_for_approval', 'shadow_failed'], true)
                ? ShadowRunStatus::Completed->value
                : ShadowRunStatus::Active->value,
        ])->save();

        $this->governanceActionService->log(
            GovernanceActionType::ShadowObserve->value,
            $shadowRun->modelRegistry,
            $shadowRun->modelRegistry->candidateEvaluation,
            'Shadow observation recorded.',
            null,
            $observation->toArray(),
        );

        $this->auditLogService->log(
            action: 'shadow_observation.recorded',
            entityType: 'shadow_run',
            entityId: $shadowRun->id,
            after: $observation->toArray(),
            context: ['decision_hint' => $summary['decision_hint']],
        );

        if ($summary['decision_hint'] === 'ready_for_approval') {
            $this->promotionWorkflowService->shadowReady(
                $shadowRun->modelRegistry,
                $shadowRun->modelRegistry->candidateEvaluation ?? app(CandidateEvaluationService::class)->evaluate($shadowRun->model_registry_id),
                $shadowRun,
            );
        }

        return $shadowRun->fresh(['modelRegistry.trainingRun', 'activeModelRegistry.modelRegistry', 'observations']);
    }
}
