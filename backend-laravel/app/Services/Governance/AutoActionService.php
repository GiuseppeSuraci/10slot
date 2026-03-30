<?php

namespace App\Services\Governance;

use App\Enums\AutoActionStatus;
use App\Models\ApprovalRequest;
use App\Models\CandidateEvaluation;
use App\Models\ModelRegistry;
use App\Models\OrchestrationRun;
use App\Repositories\AutoActionEventRepository;
use App\Services\AuditLogService;
use Illuminate\Support\Str;

class AutoActionService
{
    public function __construct(
        private readonly AutoActionEventRepository $autoActionEventRepository,
        private readonly AuditLogService $auditLogService,
    ) {
    }

    /**
     * @param array<string, mixed>|null $context
     */
    public function log(
        string $actionType,
        string $status,
        ?string $reason = null,
        ?ModelRegistry $modelRegistry = null,
        ?CandidateEvaluation $candidateEvaluation = null,
        ?ApprovalRequest $approvalRequest = null,
        ?OrchestrationRun $orchestrationRun = null,
        ?array $context = null,
    ) {
        $event = $this->autoActionEventRepository->create([
            'id' => (string) Str::uuid(),
            'action_type' => $actionType,
            'model_registry_id' => $modelRegistry?->id,
            'candidate_evaluation_id' => $candidateEvaluation?->id,
            'approval_request_id' => $approvalRequest?->id,
            'orchestration_run_id' => $orchestrationRun?->id,
            'action_status' => $status,
            'reason' => $reason,
            'context_json' => $context,
        ]);

        $this->auditLogService->log(
            action: 'auto_action.logged',
            entityType: 'auto_action_event',
            entityId: $event->id,
            after: $event->toArray(),
        );

        return $event;
    }

    public function completed(
        string $actionType,
        ?string $reason = null,
        ?ModelRegistry $modelRegistry = null,
        ?CandidateEvaluation $candidateEvaluation = null,
        ?ApprovalRequest $approvalRequest = null,
        ?OrchestrationRun $orchestrationRun = null,
        ?array $context = null,
    ) {
        return $this->log($actionType, AutoActionStatus::Completed->value, $reason, $modelRegistry, $candidateEvaluation, $approvalRequest, $orchestrationRun, $context);
    }

    public function skipped(
        string $actionType,
        string $reason,
        ?ModelRegistry $modelRegistry = null,
        ?CandidateEvaluation $candidateEvaluation = null,
        ?ApprovalRequest $approvalRequest = null,
        ?OrchestrationRun $orchestrationRun = null,
        ?array $context = null,
    ) {
        return $this->log($actionType, AutoActionStatus::Skipped->value, $reason, $modelRegistry, $candidateEvaluation, $approvalRequest, $orchestrationRun, $context);
    }

    public function failed(
        string $actionType,
        string $reason,
        ?ModelRegistry $modelRegistry = null,
        ?CandidateEvaluation $candidateEvaluation = null,
        ?ApprovalRequest $approvalRequest = null,
        ?OrchestrationRun $orchestrationRun = null,
        ?array $context = null,
    ) {
        return $this->log($actionType, AutoActionStatus::Failed->value, $reason, $modelRegistry, $candidateEvaluation, $approvalRequest, $orchestrationRun, $context);
    }
}
