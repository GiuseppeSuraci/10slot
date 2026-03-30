<?php

namespace App\Services\Governance;

use App\DTOs\Governance\CandidateEvaluationResultData;
use App\Models\BacktestRun;
use App\Models\CandidateEvaluation;
use App\Models\ImprovementEvent;
use App\Models\ModelRegistry;
use App\Models\RunReport;
use App\Repositories\CandidateEvaluationRepository;
use App\Repositories\ModelRegistryRepository;
use App\Repositories\RunReportRepository;
use App\Services\AuditLogService;
use Illuminate\Support\Str;

class CandidateEvaluationService
{
    public function __construct(
        private readonly ModelRegistryRepository $modelRegistryRepository,
        private readonly CandidateEvaluationRepository $candidateEvaluationRepository,
        private readonly GovernanceRulesService $governanceRulesService,
        private readonly CandidateScoringService $candidateScoringService,
        private readonly GovernanceActionService $governanceActionService,
        private readonly AuditLogService $auditLogService,
        private readonly RunReportRepository $runReportRepository,
        private readonly PromotionWorkflowService $promotionWorkflowService,
    ) {
    }

    public function evaluate(string $modelRegistryId): CandidateEvaluation
    {
        $model = $this->modelRegistryRepository->findForGovernanceOrFail($modelRegistryId);
        $latestBacktest = $this->modelRegistryRepository->latestBacktestForModel($model);
        $latestImprovementEvent = $latestBacktest?->improvementEvents->sortByDesc('created_at')->first();
        $latestReport = $latestBacktest
            ? $this->runReportRepository->findForRun('backtest', $latestBacktest->id)
            : null;

        $settings = $this->governanceRulesService->all();
        $payload = $this->buildEvaluationPayload($model, $latestBacktest, $latestImprovementEvent, $latestReport);
        $result = $this->candidateScoringService->score($payload, $settings);

        $evaluation = $this->candidateEvaluationRepository->upsertForModel($model->id, [
            'id' => $this->candidateEvaluationRepository->findByModel($model->id)?->id ?? (string) Str::uuid(),
            'latest_backtest_run_id' => $latestBacktest?->id,
            'latest_improvement_event_id' => $latestImprovementEvent?->id,
            'evaluation_status' => $result->evaluationStatus,
            'governance_score' => $result->governanceScore,
            'promotable_score' => $result->promotableScore,
            'stability_score' => $result->stabilityScore,
            'benchmark_score' => $result->benchmarkScore,
            'confidence_score' => $result->confidenceScore,
            'decision_hint' => $result->decisionHint,
            'decision_reason' => $result->decisionReason,
            'gates_json' => $result->gates,
            'summary_json' => array_merge($result->summary, [
                'model_name' => $model->model_name,
                'model_version' => $model->model_version,
                'latest_report_id' => $latestReport?->id,
            ]),
            'evaluated_at' => now(),
        ]);

        $this->governanceActionService->log(
            actionType: \App\Enums\GovernanceActionType::Evaluate->value,
            modelRegistry: $model,
            candidateEvaluation: $evaluation,
            reason: $result->decisionReason,
            before: null,
            after: $evaluation->toArray(),
        );

        $this->auditLogService->log(
            action: 'candidate.evaluated',
            entityType: 'model_registry',
            entityId: $model->id,
            after: [
                'candidate_evaluation_id' => $evaluation->id,
                'evaluation_status' => $evaluation->evaluation_status,
                'governance_score' => $evaluation->governance_score,
            ],
        );

        $readiness = $this->promotionWorkflowService->syncCandidateReadiness($model, $evaluation);

        return $evaluation->refresh()->load(['modelRegistry.trainingRun', 'latestBacktestRun', 'latestImprovementEvent'])->setAttribute('promotion_readiness', $readiness);
    }

    /**
     * @return array<string, mixed>
     */
    public function candidateDetail(string $modelRegistryId): array
    {
        $model = $this->modelRegistryRepository->findForGovernanceOrFail($modelRegistryId);
        $evaluation = $this->candidateEvaluationRepository->findByModel($modelRegistryId) ?? $this->evaluate($modelRegistryId);
        $latestBacktest = $this->modelRegistryRepository->latestBacktestForModel($model);
        $latestImprovementEvent = $latestBacktest?->improvementEvents->sortByDesc('created_at')->first();
        $latestReport = $latestBacktest ? $this->runReportRepository->findForRun('backtest', $latestBacktest->id) : null;

        return [
            'model_registry' => $model,
            'training_run' => $model->trainingRun,
            'latest_backtest' => $latestBacktest,
            'latest_improvement_event' => $latestImprovementEvent,
            'latest_report' => $latestReport,
            'candidate_evaluation' => $evaluation,
            'gates_json' => $evaluation->gates_json,
            'summary_json' => $evaluation->summary_json,
            'health_flags' => $evaluation->summary_json['health_flags'] ?? [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildEvaluationPayload(ModelRegistry $model, ?BacktestRun $latestBacktest, ?ImprovementEvent $latestImprovementEvent, ?RunReport $latestReport): array
    {
        $aggregateMetrics = $latestBacktest?->aggregate_metrics ?? [];
        $comparison = $latestReport?->summary_json['comparison'] ?? [];
        $stability = $latestReport?->summary_json['window_stability'] ?? [];
        $healthFlags = $latestReport?->summary_json['health_flags']
            ?? $latestImprovementEvent?->summary_json['health_flags']
            ?? [];

        return [
            'has_completed_backtest' => $latestBacktest !== null && $latestBacktest->status === 'completed',
            'has_run_report' => $latestReport !== null,
            'has_candidate_signals' => $latestImprovementEvent !== null || $latestReport !== null,
            'latest_classification' => $latestImprovementEvent?->event_type ?? $comparison['classification'] ?? 'no_meaningful_change',
            'avg_hit_rate_top_20' => (float) ($aggregateMetrics['avg_hit_rate_top_20'] ?? 0.0),
            'avg_benchmark_delta_top_20' => (float) ($aggregateMetrics['benchmark_avg_delta_top_20'] ?? 0.0),
            'stability_score' => (float) ($stability['stability_score'] ?? 0.0),
            'confidence_score' => (float) ($comparison['confidence_score'] ?? $latestImprovementEvent?->summary_json['confidence_score'] ?? 0.0),
            'total_windows' => (int) ($aggregateMetrics['total_windows'] ?? 0),
            'health_flags' => $healthFlags,
            'model_stage' => $model->stage,
        ];
    }
}
