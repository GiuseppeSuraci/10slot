<?php

namespace App\Repositories;

use App\Models\GovernanceAction;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class GovernanceActionRepository
{
    public function create(array $attributes): GovernanceAction
    {
        return GovernanceAction::query()->create($attributes);
    }

    public function paginate(int $perPage = 20): LengthAwarePaginator
    {
        return GovernanceAction::query()
            ->with(['modelRegistry.trainingRun', 'candidateEvaluation'])
            ->latest()
            ->paginate($perPage);
    }
}
