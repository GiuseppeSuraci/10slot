<?php

namespace App\Repositories;

use App\Models\ApprovalRequest;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ApprovalRequestRepository
{
    public function create(array $attributes): ApprovalRequest
    {
        return ApprovalRequest::query()->create($attributes);
    }

    public function findOrFail(string $id): ApprovalRequest
    {
        return ApprovalRequest::query()
            ->with(['modelRegistry.trainingRun', 'candidateEvaluation'])
            ->findOrFail($id);
    }

    public function paginate(int $perPage = 20): LengthAwarePaginator
    {
        return ApprovalRequest::query()
            ->with(['modelRegistry.trainingRun', 'candidateEvaluation'])
            ->latest('requested_at')
            ->paginate($perPage);
    }

    public function hasOpenForModel(string $modelRegistryId): bool
    {
        return ApprovalRequest::query()
            ->where('model_registry_id', $modelRegistryId)
            ->where('status', 'open')
            ->exists();
    }
}
