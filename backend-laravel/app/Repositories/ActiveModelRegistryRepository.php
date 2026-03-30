<?php

namespace App\Repositories;

use App\Enums\ActiveModelState;
use App\Models\ActiveModelRegistry;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ActiveModelRegistryRepository
{
    public function current(): ?ActiveModelRegistry
    {
        return ActiveModelRegistry::query()
            ->with('modelRegistry.trainingRun')
            ->where('state', ActiveModelState::Active->value)
            ->latest('activated_at')
            ->first();
    }

    public function create(array $attributes): ActiveModelRegistry
    {
        return ActiveModelRegistry::query()->create($attributes);
    }

    public function history(int $perPage = 20): LengthAwarePaginator
    {
        return ActiveModelRegistry::query()
            ->with('modelRegistry.trainingRun')
            ->latest('activated_at')
            ->paginate($perPage);
    }
}
