<?php

namespace App\Repositories;

use App\Models\PerformanceSnapshot;
use Illuminate\Support\Collection;

class PerformanceSnapshotRepository
{
    public function create(array $attributes): PerformanceSnapshot
    {
        return PerformanceSnapshot::query()->create($attributes);
    }

    public function latestForRun(string $sourceRunType, string $sourceRunId): ?PerformanceSnapshot
    {
        return PerformanceSnapshot::query()
            ->where('source_run_type', $sourceRunType)
            ->where('source_run_id', $sourceRunId)
            ->latest()
            ->first();
    }

    public function latestTrend(string $sourceRunType, int $limit = 10): Collection
    {
        return PerformanceSnapshot::query()
            ->where('source_run_type', $sourceRunType)
            ->latest('snapshot_date')
            ->limit($limit)
            ->get();
    }
}
