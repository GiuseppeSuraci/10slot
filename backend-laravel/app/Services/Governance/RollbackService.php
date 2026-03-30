<?php

namespace App\Services\Governance;

use App\DTOs\Governance\RollbackRequestData;
use App\Enums\ActiveModelState;
use App\Enums\GovernanceActionType;
use App\Enums\ModelStage;
use App\Enums\RollbackTriggerType;
use App\Models\ModelRegistry;
use App\Repositories\ActiveModelRegistryRepository;
use App\Repositories\ModelRegistryRepository;
use App\Repositories\RollbackEventRepository;
use App\Services\AuditLogService;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RollbackService
{
    public function __construct(
        private readonly ActiveModelRegistryRepository $activeModelRegistryRepository,
        private readonly ModelRegistryRepository $modelRegistryRepository,
        private readonly RollbackEventRepository $rollbackEventRepository,
        private readonly GovernanceActionService $governanceActionService,
        private readonly AuditLogService $auditLogService,
    ) {
    }

    public function rollback(RollbackRequestData $data): array
    {
        $current = $this->activeModelRegistryRepository->current();
        if ($current === null) {
            throw ValidationException::withMessages(['target_model_registry_id' => 'No active model available for rollback.']);
        }

        $target = $data->targetModelRegistryId
            ? $this->modelRegistryRepository->findForGovernanceOrFail($data->targetModelRegistryId)
            : $this->resolvePreviousActiveTarget($current->model_registry_id);

        if ($target === null) {
            throw ValidationException::withMessages(['target_model_registry_id' => 'No rollback target available.']);
        }

        if ($target->id === $current->model_registry_id) {
            throw ValidationException::withMessages(['target_model_registry_id' => 'Rollback target must differ from current active model.']);
        }

        $fromModel = $current->modelRegistry;
        $fromBefore = $fromModel->toArray();
        $current->forceFill([
            'state' => ActiveModelState::Retired->value,
            'deactivated_at' => now(),
            'deactivation_reason' => $data->reason,
        ])->save();

        $fromModel->forceFill([
            'is_active' => false,
            'stage' => ModelStage::Retired->value,
            'retired_at' => now(),
        ])->save();

        $targetBefore = $target->toArray();
        $target->forceFill([
            'is_active' => true,
            'stage' => ModelStage::Active->value,
            'promotion_decision' => 'rollback_restore',
            'promotion_reason' => $data->reason,
            'promoted_at' => now(),
            'retired_at' => null,
        ])->save();

        ModelRegistry::query()->where('id', '!=', $target->id)->update(['is_active' => false]);

        $newActive = $this->activeModelRegistryRepository->create([
            'id' => (string) Str::uuid(),
            'model_registry_id' => $target->id,
            'activated_at' => now(),
            'activation_reason' => $data->reason,
            'state' => ActiveModelState::Active->value,
            'baseline_metrics_json' => [
                'rollback' => true,
                'restored_from' => $fromModel->id,
            ],
        ]);

        $event = $this->rollbackEventRepository->create([
            'id' => (string) Str::uuid(),
            'from_model_registry_id' => $fromModel->id,
            'to_model_registry_id' => $target->id,
            'active_model_registry_id' => $current->id,
            'trigger_type' => RollbackTriggerType::Manual->value,
            'observed_degradation_json' => [
                'from_stage' => $fromBefore['stage'] ?? null,
                'to_stage' => $targetBefore['stage'] ?? null,
            ],
            'rollback_reason' => $data->reason,
            'executed_at' => now(),
        ]);

        $this->governanceActionService->log(
            GovernanceActionType::Rollback->value,
            $target,
            $target->candidateEvaluation,
            $data->reason,
            $targetBefore,
            $target->toArray(),
        );

        $this->auditLogService->log(
            action: 'active_model.rollback_executed',
            entityType: 'rollback_event',
            entityId: $event->id,
            after: $event->toArray(),
            context: ['from_model_registry_id' => $fromModel->id, 'to_model_registry_id' => $target->id],
        );

        return [
            'rollback_event' => $event->fresh(['fromModel.trainingRun', 'toModel.trainingRun']),
            'active_model' => $newActive->fresh(['modelRegistry.trainingRun']),
        ];
    }

    private function resolvePreviousActiveTarget(string $currentModelRegistryId): ?ModelRegistry
    {
        $previousEntry = $this->activeModelRegistryRepository->history(20)
            ->getCollection()
            ->first(fn ($entry) => $entry->model_registry_id !== $currentModelRegistryId);

        return $previousEntry?->modelRegistry;
    }
}
