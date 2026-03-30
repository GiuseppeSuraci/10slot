<?php

namespace App\Services\Governance;

use App\Enums\PromotionWorkflowEventType;
use App\Enums\PromotionWorkflowState;
use App\Models\ApprovalRequest;
use App\Models\CandidateEvaluation;
use App\Models\ModelRegistry;
use App\Models\ShadowRun;
use App\Repositories\ApprovalRequestRepository;
use App\Repositories\PromotionWorkflowEventRepository;
use Illuminate\Support\Str;

class PromotionWorkflowService
{
    public function __construct(
        private readonly PromotionWorkflowEventRepository $promotionWorkflowEventRepository,
        private readonly SystemModeService $systemModeService,
        private readonly PolicyCenterService $policyCenterService,
        private readonly ApprovalRequestRepository $approvalRequestRepository,
    ) {
    }

    public function timeline(string $modelRegistryId): array
    {
        return [
            'events' => $this->promotionWorkflowEventRepository->timelineForModel($modelRegistryId)->values(),
            'system_mode' => $this->systemModeService->current(),
        ];
    }

    public function emit(
        ModelRegistry $model,
        string $eventType,
        ?string $fromState = null,
        ?string $toState = null,
        ?string $reason = null,
        ?array $payload = null,
        ?CandidateEvaluation $candidateEvaluation = null,
        ?ApprovalRequest $approvalRequest = null,
        ?ShadowRun $shadowRun = null,
    ): void {
        $this->promotionWorkflowEventRepository->create([
            'id' => (string) Str::uuid(),
            'model_registry_id' => $model->id,
            'candidate_evaluation_id' => $candidateEvaluation?->id,
            'approval_request_id' => $approvalRequest?->id,
            'shadow_run_id' => $shadowRun?->id,
            'event_type' => $eventType,
            'from_state' => $fromState,
            'to_state' => $toState,
            'event_reason' => $reason,
            'payload_json' => $payload,
        ]);
    }

    /**
     * @return array{promotion_ready: bool, reason: string}
     */
    public function syncCandidateReadiness(ModelRegistry $model, CandidateEvaluation $evaluation): array
    {
        $mode = $this->systemModeService->current();
        $workflowPolicies = $this->policyCenterService->group('workflow');
        $promotionReady = $evaluation->evaluation_status === 'promotable';
        $reason = $promotionReady ? 'Candidate passed promotion readiness checks.' : 'Candidate did not pass promotion readiness checks.';

        if ($evaluation->evaluation_status === 'watchlist') {
            $this->emit(
                $model,
                PromotionWorkflowEventType::EnteredWatchlist->value,
                PromotionWorkflowState::Candidate->value,
                PromotionWorkflowState::Watchlist->value,
                $evaluation->decision_reason,
                ['evaluation_status' => $evaluation->evaluation_status],
                $evaluation,
            );
        } elseif ($promotionReady) {
            $this->emit(
                $model,
                PromotionWorkflowEventType::MarkedPromotionReady->value,
                PromotionWorkflowState::Candidate->value,
                PromotionWorkflowState::PromotionReady->value,
                $reason,
                ['evaluation_status' => $evaluation->evaluation_status],
                $evaluation,
            );

            if (
                $mode['active_mode'] === 'auto'
                && (bool) ($workflowPolicies['auto_open_approval_request'] ?? true)
                && ! $this->hasOpenApprovalRequest($model->id)
            ) {
                app(ApprovalRequestService::class)->create([
                    'model_registry_id' => $model->id,
                    'candidate_evaluation_id' => $evaluation->id,
                    'request_type' => 'promotion',
                    'context_json' => ['origin' => 'auto_mode'],
                ]);
            }
        } elseif ($evaluation->evaluation_status === 'rejected') {
            $this->emit(
                $model,
                PromotionWorkflowEventType::RejectedByPolicy->value,
                PromotionWorkflowState::Candidate->value,
                PromotionWorkflowState::Rejected->value,
                $evaluation->decision_reason,
                ['evaluation_status' => $evaluation->evaluation_status],
                $evaluation,
            );
        }

        return ['promotion_ready' => $promotionReady, 'reason' => $reason];
    }

    public function shadowEntered(ModelRegistry $model, CandidateEvaluation $evaluation, ShadowRun $shadowRun): void
    {
        $this->emit(
            $model,
            PromotionWorkflowEventType::EnteredShadow->value,
            PromotionWorkflowState::Watchlist->value,
            PromotionWorkflowState::Shadow->value,
            'Candidate entered shadow mode.',
            ['shadow_run_id' => $shadowRun->id],
            $evaluation,
            null,
            $shadowRun,
        );
    }

    public function shadowReady(ModelRegistry $model, CandidateEvaluation $evaluation, ShadowRun $shadowRun): void
    {
        $this->emit(
            $model,
            PromotionWorkflowEventType::ShadowBecameReady->value,
            PromotionWorkflowState::Shadow->value,
            PromotionWorkflowState::PromotionReady->value,
            'Shadow run reached ready_for_approval.',
            ['shadow_run_id' => $shadowRun->id],
            $evaluation,
            null,
            $shadowRun,
        );
    }

    public function approvalRequested(ModelRegistry $model, CandidateEvaluation $evaluation, ApprovalRequest $request, bool $auto = false): void
    {
        $this->emit(
            $model,
            PromotionWorkflowEventType::ApprovalRequested->value,
            PromotionWorkflowState::PromotionReady->value,
            PromotionWorkflowState::ApprovalPending->value,
            $auto ? 'Approval request opened automatically.' : 'Approval request opened manually.',
            ['auto' => $auto],
            $evaluation,
            $request,
        );
    }

    public function approvalApproved(ModelRegistry $model, ?CandidateEvaluation $evaluation, ApprovalRequest $request): void
    {
        $this->emit(
            $model,
            PromotionWorkflowEventType::ApprovalApproved->value,
            PromotionWorkflowState::ApprovalPending->value,
            PromotionWorkflowState::PromotionReady->value,
            $request->decision_reason,
            null,
            $evaluation,
            $request,
        );
    }

    public function approvalRejected(ModelRegistry $model, ?CandidateEvaluation $evaluation, ApprovalRequest $request): void
    {
        $this->emit(
            $model,
            PromotionWorkflowEventType::ApprovalRejected->value,
            PromotionWorkflowState::ApprovalPending->value,
            PromotionWorkflowState::Rejected->value,
            $request->decision_reason,
            null,
            $evaluation,
            $request,
        );
    }

    public function promoted(ModelRegistry $model, ?CandidateEvaluation $evaluation, ?string $reason = null): void
    {
        $this->emit(
            $model,
            PromotionWorkflowEventType::PromotedToActive->value,
            PromotionWorkflowState::PromotionReady->value,
            PromotionWorkflowState::Active->value,
            $reason,
            null,
            $evaluation,
        );
    }

    public function retired(ModelRegistry $model, ?string $reason = null): void
    {
        $this->emit(
            $model,
            PromotionWorkflowEventType::RetiredFromActive->value,
            PromotionWorkflowState::Active->value,
            PromotionWorkflowState::Retired->value,
            $reason,
        );
    }

    private function hasOpenApprovalRequest(string $modelRegistryId): bool
    {
        return $this->approvalRequestRepository->hasOpenForModel($modelRegistryId);
    }
}
