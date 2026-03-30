<?php

namespace App\Repositories;

use App\Models\ModelRegistry;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ModelRegistryRepository
{
    public function paginate(int $perPage = 20): LengthAwarePaginator
    {
        return ModelRegistry::query()
            ->with(['trainingRun', 'candidateEvaluation', 'activeEntries'])
            ->latest()
            ->paginate($perPage);
    }

    public function findOrFail(string $id): ModelRegistry
    {
        return ModelRegistry::query()
            ->with(['trainingRun', 'candidateEvaluation', 'activeEntries'])
            ->findOrFail($id);
    }

    public function findForGovernanceOrFail(string $id): ModelRegistry
    {
        return ModelRegistry::query()
            ->with(['trainingRun.featureSetVersion', 'candidateEvaluation', 'activeEntries'])
            ->findOrFail($id);
    }

    public function latestBacktestForModel(ModelRegistry $modelRegistry): ?\App\Models\BacktestRun
    {
        return \App\Models\BacktestRun::query()
            ->with(['improvementEvents', 'windows'])
            ->where(function ($query) use ($modelRegistry): void {
                $query->where('model_registry_id', $modelRegistry->id)
                    ->orWhere('feature_set_version_id', $modelRegistry->trainingRun?->feature_set_version_id);
            })
            ->where('status', 'completed')
            ->latest('started_at')
            ->first();
    }
}
