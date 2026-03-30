<?php

namespace App\Repositories;

use App\Models\ImprovementEvent;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class ImprovementEventRepository
{
    public function create(array $attributes): ImprovementEvent
    {
        return ImprovementEvent::query()->create($attributes);
    }

    public function latest(): ?ImprovementEvent
    {
        return ImprovementEvent::query()
            ->with(['currentRun', 'previousRun'])
            ->latest()
            ->first();
    }

    public function latestForRun(string $runId): ?ImprovementEvent
    {
        return ImprovementEvent::query()
            ->where('current_run_id', $runId)
            ->latest()
            ->first();
    }

    public function paginate(int $perPage = 20): LengthAwarePaginator
    {
        return ImprovementEvent::query()
            ->with(['currentRun', 'previousRun'])
            ->latest()
            ->paginate($perPage);
    }

    public function classificationCounts(): Collection
    {
        return ImprovementEvent::query()
            ->selectRaw('event_type, count(*) as aggregate')
            ->groupBy('event_type')
            ->pluck('aggregate', 'event_type');
    }
}
