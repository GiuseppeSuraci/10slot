<?php

namespace App\Repositories;

use App\Models\RunComparison;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class RunComparisonRepository
{
    public function create(array $attributes): RunComparison
    {
        return RunComparison::query()->create($attributes);
    }

    public function findOrFail(string $id): RunComparison
    {
        return RunComparison::query()
            ->with(['primaryRun.featureSetVersion', 'secondaryRun.featureSetVersion'])
            ->findOrFail($id);
    }

    public function latestForRun(string $runId): ?RunComparison
    {
        return RunComparison::query()
            ->where('primary_run_id', $runId)
            ->latest()
            ->first();
    }

    public function paginate(int $perPage = 20): LengthAwarePaginator
    {
        return RunComparison::query()
            ->with(['primaryRun', 'secondaryRun'])
            ->latest()
            ->paginate($perPage);
    }
}
