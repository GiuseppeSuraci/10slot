<?php

namespace App\Services\Governance;

use App\Enums\AutoActionType;
use App\Models\CandidateEvaluation;
use App\Models\ModelRegistry;
use App\Repositories\ApprovalRequestRepository;

class ScheduledEvaluationService
{
    public function __construct(
        private readonly CandidateEvaluationService $candidateEvaluationService,
        private readonly ApprovalRequestRepository $approvalRequestRepository,
        private readonly ApprovalRequestService $approvalRequestService,
        private readonly SystemModeService $systemModeService,
        private readonly PolicyCenterService $policyCenterService,
        private readonly AutoActionService $autoActionService,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function refreshCandidates(?\App\Models\OrchestrationRun $orchestrationRun = null): array
    {
        $models = ModelRegistry::query()->latest()->get();
        $evaluated = 0;
        $statuses = [];

        foreach ($models as $model) {
            $evaluation = $this->candidateEvaluationService->evaluate($model->id);
            $evaluated++;
            $statuses[$evaluation->evaluation_status] = ($statuses[$evaluation->evaluation_status] ?? 0) + 1;

            $this->autoActionService->completed(
                AutoActionType::CandidateEvaluationRefresh->value,
                'Candidate evaluation refreshed.',
                $model,
                $evaluation,
                orchestrationRun: $orchestrationRun,
                context: ['evaluation_status' => $evaluation->evaluation_status],
            );
        }

        return [
            'evaluated_count' => $evaluated,
            'status_breakdown' => $statuses,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function reviewShadowRuns(?\App\Models\OrchestrationRun $orchestrationRun = null): array
    {
        $shadowRuns = \App\Models\ShadowRun::query()->latest('shadow_start_ts')->get();
        $ready = 0;
        $failed = 0;

        foreach ($shadowRuns as $shadowRun) {
            $hint = $shadowRun->decision_hint ?? 'insufficient_observations';
            if ($hint === 'ready_for_approval') {
                $ready++;
            } elseif ($hint === 'shadow_failed') {
                $failed++;
            }

            $this->autoActionService->completed(
                AutoActionType::ShadowReadinessReview->value,
                'Shadow run reviewed.',
                $shadowRun->modelRegistry,
                $shadowRun->modelRegistry?->candidateEvaluation,
                orchestrationRun: $orchestrationRun,
                context: [
                    'shadow_run_id' => $shadowRun->id,
                    'decision_hint' => $hint,
                ],
            );
        }

        return [
            'reviewed_count' => $shadowRuns->count(),
            'ready_for_approval_count' => $ready,
            'shadow_failed_count' => $failed,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function autoOpenApprovalRequests(?\App\Models\OrchestrationRun $orchestrationRun = null): array
    {
        $mode = $this->systemModeService->current();
        $workflowPolicies = $this->policyCenterService->group('workflow');

        if ($mode['active_mode'] !== 'auto' || ! (bool) ($workflowPolicies['auto_open_approval_request'] ?? true)) {
            $this->autoActionService->skipped(
                AutoActionType::AutoOpenApprovalRequest->value,
                'Auto approval opening disabled by mode or policy.',
                orchestrationRun: $orchestrationRun,
            );

            return ['opened_count' => 0, 'skipped' => true];
        }

        $evaluations = CandidateEvaluation::query()
            ->where('evaluation_status', 'promotable')
            ->latest('evaluated_at')
            ->get();

        $opened = 0;

        foreach ($evaluations as $evaluation) {
            if ($this->approvalRequestRepository->hasOpenForModel($evaluation->model_registry_id)) {
                continue;
            }

            $shadowRun = $evaluation->modelRegistry?->shadowRuns()->latest('shadow_start_ts')->first();
            if ($shadowRun !== null && ! in_array($shadowRun->decision_hint, ['ready_for_approval', 'insufficient_observations'], true)) {
                $this->autoActionService->skipped(
                    AutoActionType::AutoOpenApprovalRequest->value,
                    'Shadow decision hint is not positive enough for auto-open.',
                    $evaluation->modelRegistry,
                    $evaluation,
                    orchestrationRun: $orchestrationRun,
                    context: ['shadow_run_id' => $shadowRun->id, 'decision_hint' => $shadowRun->decision_hint],
                );
                continue;
            }

            $approvalRequest = $this->approvalRequestService->create([
                'model_registry_id' => $evaluation->model_registry_id,
                'candidate_evaluation_id' => $evaluation->id,
                'request_type' => 'promotion',
                'context_json' => ['origin' => 'orchestration_auto_open'],
            ]);

            $opened++;

            $this->autoActionService->completed(
                AutoActionType::AutoOpenApprovalRequest->value,
                'Approval request opened automatically by orchestration.',
                $evaluation->modelRegistry,
                $evaluation,
                $approvalRequest,
                $orchestrationRun,
            );
        }

        return ['opened_count' => $opened];
    }
}
