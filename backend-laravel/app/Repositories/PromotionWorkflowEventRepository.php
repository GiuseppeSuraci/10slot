<?php

namespace App\Repositories;

use App\Models\PromotionWorkflowEvent;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class PromotionWorkflowEventRepository
{
    public function create(array $attributes): PromotionWorkflowEvent
    {
        return PromotionWorkflowEvent::query()->create($attributes);
    }

    public function paginate(int $perPage = 20): LengthAwarePaginator
    {
        return PromotionWorkflowEvent::query()
            ->with(['modelRegistry.trainingRun', 'candidateEvaluation', 'approvalRequest', 'shadowRun'])
            ->latest()
            ->paginate($perPage);
    }

    public function timelineForModel(string $modelRegistryId): Collection
    {
        return PromotionWorkflowEvent::query()
            ->with(['candidateEvaluation', 'approvalRequest', 'shadowRun'])
            ->where('model_registry_id', $modelRegistryId)
            ->orderBy('created_at')
            ->get();
    }
}
