<?php

namespace App\Repositories;

use App\Models\ShadowObservation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ShadowObservationRepository
{
    public function create(array $attributes): ShadowObservation
    {
        return ShadowObservation::query()->create($attributes);
    }

    public function paginateForShadowRun(string $shadowRunId, int $perPage = 20): LengthAwarePaginator
    {
        return ShadowObservation::query()
            ->where('shadow_run_id', $shadowRunId)
            ->latest('observed_at')
            ->paginate($perPage);
    }
}
