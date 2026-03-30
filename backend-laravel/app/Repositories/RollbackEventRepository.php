<?php

namespace App\Repositories;

use App\Models\RollbackEvent;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class RollbackEventRepository
{
    public function create(array $attributes): RollbackEvent
    {
        return RollbackEvent::query()->create($attributes);
    }

    public function paginate(int $perPage = 20): LengthAwarePaginator
    {
        return RollbackEvent::query()
            ->with(['fromModel.trainingRun', 'toModel.trainingRun', 'activeModelRegistry'])
            ->latest('executed_at')
            ->paginate($perPage);
    }
}
