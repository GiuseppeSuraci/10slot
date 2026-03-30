<?php

namespace App\Services\Governance;

use App\DTOs\Governance\PromoteCandidateRequestData;
use App\Enums\ActiveModelState;
use App\Enums\CandidateEvaluationStatus;
use App\Enums\GovernanceActionType;
use App\Enums\ModelStage;
use App\Models\ActiveModelRegistry;
use App\Models\ModelRegistry;
use App\Repositories\ActiveModelRegistryRepository;
use App\Repositories\CandidateEvaluationRepository;
use App\Repositories\ModelRegistryRepository;
use App\Services\AuditLogService;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ActiveModelService
{
    public function __construct(
        private readonly ActiveModelRegistryRepository $activeModelRegistryRepository,
        private readonly CandidateEvaluationRepository $candidateEvaluationRepository,
        private readonly CandidateEvaluationService $candidateEvaluationService,
        private readonly ModelRegistryRepository $modelRegistryRepository,
        private readonly GovernanceActionService $governanceActionService,
        private readonly AuditLogService $auditLogService,
        private readonly PromotionWorkflowService $promotionWorkflowService,
    ) {
    }

    public function current(): ?ActiveModelRegistry
    {
        return $this->activeModelRegistryRepository->current();
    }

    public function history(int $perPage = 20)
    {
        return $this->activeModelRegistryRepository->history($perPage);
    }

    public function promote(PromoteCandidateRequestData $requestData): array
    {
        if ($requestData->force && blank($requestData->reason)) {
            throw ValidationException::withMessages([
                'reason' => 'A reason is required when force=true.',
            ]);
        }

        $model = $this->modelRegistryRepository->findForGovernanceOrFail($requestData->modelRegistryId);
        $evaluation = $this->candidateEvaluationRepository->findByModel($model->id) ?? $this->candidateEvaluationService->evaluate($model->id);

        if (! $requestData->force && $evaluation->evaluation_status !== CandidateEvaluationStatus::Promotable->value) {
            throw ValidationException::withMessages([
                'model_registry_id' => 'Candidate is not promotable without force=true.',
            ]);
        }

        $current = $this->current();
        if ($current !== null && $current->model_registry_id !== $model->id) {
            $this->retireCurrent($current, $requestData->reason ?? 'Superseded by a newer candidate.');
        }

        ModelRegistry::query()->where('id', '!=', $model->id)->update([
            'is_active' => false,
        ]);

        $before = $model->toArray();
        $model->forceFill([
            'is_active' => true,
            'stage' => ModelStage::Active->value,
            'promotion_decision' => $requestData->force ? 'forced_manual_promotion' : 'manual_promotion',
            'promotion_reason' => $requestData->reason ?? 'Manual promotion after candidate evaluation.',
            'promoted_at' => now(),
            'retired_at' => null,
        ])->save();

        $activeEntry = $this->activeModelRegistryRepository->create([
            'id' => (string) Str::uuid(),
            'model_registry_id' => $model->id,
            'activated_at' => now(),
            'activation_reason' => $requestData->reason ?? 'Manual promotion after governance gates passed.',
            'state' => ActiveModelState::Active->value,
            'baseline_metrics_json' => [
                'governance_score' => $evaluation->governance_score,
                'promotable_score' => $evaluation->promotable_score,
                'stability_score' => $evaluation->stability_score,
                'benchmark_score' => $evaluation->benchmark_score,
                'confidence_score' => $evaluation->confidence_score,
                'summary' => $evaluation->summary_json,
            ],
        ])->load('modelRegistry.trainingRun');

        $this->governanceActionService->log(
            actionType: $requestData->force ? GovernanceActionType::ForcePromote->value : GovernanceActionType::Promote->value,
            modelRegistry: $model,
            candidateEvaluation: $evaluation,
            reason: $requestData->reason,
            before: $before,
            after: $model->toArray(),
        );

        $this->auditLogService->log(
            action: $requestData->force ? 'active_model.force_promoted' : 'active_model.promoted',
            entityType: 'model_registry',
            entityId: $model->id,
            before: $before,
            after: $model->toArray(),
            context: [
                'candidate_evaluation_id' => $evaluation->id,
                'active_model_registry_id' => $activeEntry->id,
            ],
        );

        $this->promotionWorkflowService->promoted($model, $evaluation, $requestData->reason);

        return [
            'active_model' => $activeEntry,
            'candidate_evaluation' => $evaluation,
            'promotion' => [
                'forced' => $requestData->force,
                'reason' => $requestData->reason,
            ],
        ];
    }

    private function retireCurrent(ActiveModelRegistry $current, string $reason): void
    {
        $current->forceFill([
            'state' => ActiveModelState::Retired->value,
            'deactivated_at' => now(),
            'deactivation_reason' => $reason,
        ])->save();

        $model = $current->modelRegistry;
        $before = $model->toArray();
        $model->forceFill([
            'is_active' => false,
            'stage' => ModelStage::Retired->value,
            'retired_at' => now(),
        ])->save();

        $this->governanceActionService->log(
            actionType: GovernanceActionType::Retire->value,
            modelRegistry: $model,
            reason: $reason,
            before: $before,
            after: $model->toArray(),
        );

        $this->auditLogService->log(
            action: 'active_model.retired',
            entityType: 'model_registry',
            entityId: $model->id,
            before: $before,
            after: $model->toArray(),
        );

        $this->promotionWorkflowService->retired($model, $reason);
    }
}
