<?php

namespace App\Repositories;

use App\Models\ShadowRun;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ShadowRunRepository
{
    public function create(array $attributes): ShadowRun
    {
        return ShadowRun::query()->create($attributes);
    }

    public function findOrFail(string $id): ShadowRun
    {
        return ShadowRun::query()
            ->with(['modelRegistry.trainingRun', 'activeModelRegistry.modelRegistry', 'sourceBacktestRun', 'observations'])
            ->findOrFail($id);
    }

    public function paginate(int $perPage = 20): LengthAwarePaginator
    {
        return ShadowRun::query()
            ->with(['modelRegistry.trainingRun', 'activeModelRegistry.modelRegistry'])
            ->latest('shadow_start_ts')
            ->paginate($perPage);
    }
}
