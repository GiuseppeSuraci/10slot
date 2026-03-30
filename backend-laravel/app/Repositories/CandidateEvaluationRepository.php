<?php

namespace App\Repositories;

use App\Models\CandidateEvaluation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class CandidateEvaluationRepository
{
    public function upsertForModel(string $modelRegistryId, array $attributes): CandidateEvaluation
    {
        $evaluation = CandidateEvaluation::query()->firstOrNew([
            'model_registry_id' => $modelRegistryId,
        ]);

        $evaluation->fill($attributes)->save();

        return $evaluation->fresh(['modelRegistry.trainingRun', 'latestBacktestRun', 'latestImprovementEvent']);
    }

    public function findByModelOrFail(string $modelRegistryId): CandidateEvaluation
    {
        return CandidateEvaluation::query()
            ->with(['modelRegistry.trainingRun', 'latestBacktestRun', 'latestImprovementEvent'])
            ->where('model_registry_id', $modelRegistryId)
            ->firstOrFail();
    }

    public function findByModel(string $modelRegistryId): ?CandidateEvaluation
    {
        return CandidateEvaluation::query()
            ->with(['modelRegistry.trainingRun', 'latestBacktestRun', 'latestImprovementEvent'])
            ->where('model_registry_id', $modelRegistryId)
            ->first();
    }

    public function paginate(int $perPage = 20): LengthAwarePaginator
    {
        return CandidateEvaluation::query()
            ->with(['modelRegistry.trainingRun', 'latestBacktestRun', 'latestImprovementEvent'])
            ->latest('evaluated_at')
            ->paginate($perPage);
    }
}
