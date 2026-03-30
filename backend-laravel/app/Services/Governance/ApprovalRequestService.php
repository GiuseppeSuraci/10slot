<?php

namespace App\Services\Governance;

use App\Enums\ApprovalRequestStatus;
use App\Enums\ApprovalRequestType;
use App\Enums\AutoActionType;
use App\Enums\GovernanceActionType;
use App\Repositories\ApprovalRequestRepository;
use App\Repositories\CandidateEvaluationRepository;
use App\Repositories\ModelRegistryRepository;
use App\Repositories\ShadowRunRepository;
use App\Services\AuditLogService;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ApprovalRequestService
{
    public function __construct(
        private readonly ApprovalRequestRepository $approvalRequestRepository,
        private readonly ModelRegistryRepository $modelRegistryRepository,
        private readonly CandidateEvaluationRepository $candidateEvaluationRepository,
        private readonly ShadowRunRepository $shadowRunRepository,
        private readonly GovernanceRulesService $governanceRulesService,
        private readonly GovernanceActionService $governanceActionService,
        private readonly AuditLogService $auditLogService,
        private readonly PromotionWorkflowService $promotionWorkflowService,
        private readonly AutoActionService $autoActionService,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function create(array $payload)
    {
        $model = $this->modelRegistryRepository->findForGovernanceOrFail((string) $payload['model_registry_id']);
        $evaluation = isset($payload['candidate_evaluation_id'])
            ? $this->candidateEvaluationRepository->findByModelOrFail($model->id)
            : ($this->candidateEvaluationRepository->findByModel($model->id) ?? app(CandidateEvaluationService::class)->evaluate($model->id));

        $shadowReady = false;
        $latestShadowRun = $model->shadowRuns()->latest('shadow_start_ts')->first();
        if ($latestShadowRun !== null) {
            $shadowReady = ($latestShadowRun->decision_hint === 'ready_for_approval');
        }

        if (! in_array($evaluation->evaluation_status, ['promotable'], true) && ! $shadowReady) {
            throw ValidationException::withMessages([
                'model_registry_id' => 'Approval request requires a promotable candidate or a shadow run ready_for_approval.',
            ]);
        }

        $expiryHours = (int) ($this->governanceRulesService->all()['approval_request_expiry_hours'] ?? 48);
        $approvalRequest = $this->approvalRequestRepository->create([
            'id' => (string) Str::uuid(),
            'model_registry_id' => $model->id,
            'candidate_evaluation_id' => $evaluation->id,
            'request_type' => $shadowReady ? ApprovalRequestType::ShadowPromotion->value : ApprovalRequestType::Promotion->value,
            'status' => ApprovalRequestStatus::Open->value,
            'requested_at' => now(),
            'expires_at' => $expiryHours > 0 ? now()->addHours($expiryHours) : null,
            'context_json' => (array) ($payload['context_json'] ?? []),
        ]);

        $this->governanceActionService->log(
            GovernanceActionType::ApprovalRequestCreate->value,
            $model,
            $evaluation,
            'Approval request opened.',
            null,
            $approvalRequest->toArray(),
        );

        $this->auditLogService->log(
            action: 'approval_request.created',
            entityType: 'approval_request',
            entityId: $approvalRequest->id,
            after: $approvalRequest->toArray(),
        );

        $this->promotionWorkflowService->approvalRequested($model, $evaluation, $approvalRequest, (($payload['context_json']['origin'] ?? null) === 'auto_mode'));

        if (in_array(($payload['context_json']['origin'] ?? null), ['auto_mode', 'orchestration_auto_open'], true)) {
            $this->autoActionService->completed(
                AutoActionType::AutoOpenApprovalRequest->value,
                'Approval request opened automatically.',
                $model,
                $evaluation,
                $approvalRequest,
                context: ['origin' => $payload['context_json']['origin'] ?? null],
            );
        }

        return $approvalRequest->fresh(['modelRegistry.trainingRun', 'candidateEvaluation']);
    }
}
