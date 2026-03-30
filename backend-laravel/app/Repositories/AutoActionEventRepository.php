<?php

namespace App\Repositories;

use App\Models\AutoActionEvent;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class AutoActionEventRepository
{
    public function create(array $attributes): AutoActionEvent
    {
        return AutoActionEvent::query()->create($attributes);
    }

    public function latest(int $limit = 10)
    {
        return AutoActionEvent::query()->latest()->limit($limit)->get();
    }

    public function paginate(int $perPage = 20): LengthAwarePaginator
    {
        return AutoActionEvent::query()
            ->with(['modelRegistry.trainingRun', 'candidateEvaluation', 'approvalRequest', 'orchestrationRun'])
            ->latest()
            ->paginate($perPage);
    }
}
