<?php

namespace App\Repositories;

use App\Models\DriftAlert;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class DriftAlertRepository
{
    public function create(array $attributes): DriftAlert
    {
        return DriftAlert::query()->create($attributes);
    }

    public function findOrFail(string $id): DriftAlert
    {
        return DriftAlert::query()->with('activeModelRegistry.modelRegistry.trainingRun')->findOrFail($id);
    }

    public function paginate(int $perPage = 20): LengthAwarePaginator
    {
        return DriftAlert::query()
            ->with('activeModelRegistry.modelRegistry.trainingRun')
            ->latest()
            ->paginate($perPage);
    }
}
