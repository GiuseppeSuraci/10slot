<?php

namespace App\Services\Governance;

use App\DTOs\Governance\ApproveCandidateRequestData;
use App\DTOs\Governance\PromoteCandidateRequestData;
use App\DTOs\Governance\RejectCandidateRequestData;
use App\Enums\ApprovalRequestStatus;
use App\Enums\GovernanceActionType;
use App\Repositories\ApprovalRequestRepository;
use App\Services\AuditLogService;
use Illuminate\Validation\ValidationException;

class ApprovalWorkflowService
{
    public function __construct(
        private readonly ApprovalRequestRepository $approvalRequestRepository,
        private readonly GovernanceActionService $governanceActionService,
        private readonly PromotionService $promotionService,
        private readonly AuditLogService $auditLogService,
        private readonly PromotionWorkflowService $promotionWorkflowService,
    ) {
    }

    public function approve(string $approvalRequestId, ApproveCandidateRequestData $data): array
    {
        $request = $this->approvalRequestRepository->findOrFail($approvalRequestId);
        if ($request->status !== ApprovalRequestStatus::Open->value) {
            throw ValidationException::withMessages(['id' => 'Only open requests can be approved.']);
        }

        $request->forceFill([
            'status' => ApprovalRequestStatus::Approved->value,
            'decided_at' => now(),
            'decision_reason' => $data->reason,
        ])->save();

        $promotion = null;
        if ($data->promoteNow) {
            $promotion = $this->promotionService->promote(
                new PromoteCandidateRequestData(
                    modelRegistryId: $request->model_registry_id,
                    force: false,
                    reason: $data->reason,
                )
            );
        }

        $this->governanceActionService->log(
            GovernanceActionType::ApprovalApprove->value,
            $request->modelRegistry,
            $request->candidateEvaluation,
            $data->reason,
            null,
            $request->toArray(),
        );

        $this->auditLogService->log(
            action: 'approval_request.approved',
            entityType: 'approval_request',
            entityId: $request->id,
            after: $request->toArray(),
            context: ['promote_now' => $data->promoteNow],
        );

        $this->promotionWorkflowService->approvalApproved($request->modelRegistry, $request->candidateEvaluation, $request);

        return [
            'approval_request' => $request->fresh(['modelRegistry.trainingRun', 'candidateEvaluation']),
            'promotion' => $promotion,
        ];
    }

    public function reject(string $approvalRequestId, RejectCandidateRequestData $data)
    {
        $request = $this->approvalRequestRepository->findOrFail($approvalRequestId);
        if ($request->status !== ApprovalRequestStatus::Open->value) {
            throw ValidationException::withMessages(['id' => 'Only open requests can be rejected.']);
        }

        $request->forceFill([
            'status' => ApprovalRequestStatus::Rejected->value,
            'decided_at' => now(),
            'decision_reason' => $data->reason,
        ])->save();

        $this->governanceActionService->log(
            GovernanceActionType::ApprovalReject->value,
            $request->modelRegistry,
            $request->candidateEvaluation,
            $data->reason,
            null,
            $request->toArray(),
        );

        $this->auditLogService->log(
            action: 'approval_request.rejected',
            entityType: 'approval_request',
            entityId: $request->id,
            after: $request->toArray(),
        );

        $this->promotionWorkflowService->approvalRejected($request->modelRegistry, $request->candidateEvaluation, $request);

        return $request->fresh(['modelRegistry.trainingRun', 'candidateEvaluation']);
    }
}
