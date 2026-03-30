<?php

namespace App\Repositories;

use App\Models\ActiveMonitorEvent;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ActiveMonitorEventRepository
{
    public function create(array $attributes): ActiveMonitorEvent
    {
        return ActiveMonitorEvent::query()->create($attributes);
    }

    public function latestForActive(string $activeModelRegistryId): ?ActiveMonitorEvent
    {
        return ActiveMonitorEvent::query()
            ->where('active_model_registry_id', $activeModelRegistryId)
            ->latest('observed_at')
            ->first();
    }

    public function paginate(int $perPage = 20): LengthAwarePaginator
    {
        return ActiveMonitorEvent::query()
            ->with(['activeModelRegistry.modelRegistry.trainingRun'])
            ->latest('observed_at')
            ->paginate($perPage);
    }
}
