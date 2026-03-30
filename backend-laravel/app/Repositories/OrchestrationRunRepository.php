<?php

namespace App\Repositories;

use App\Models\OrchestrationRun;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class OrchestrationRunRepository
{
    public function create(array $attributes): OrchestrationRun
    {
        return OrchestrationRun::query()->create($attributes);
    }

    public function findOrFail(string $id): OrchestrationRun
    {
        return OrchestrationRun::query()->with(['steps', 'autoActions'])->findOrFail($id);
    }

    public function latest(): ?OrchestrationRun
    {
        return OrchestrationRun::query()->with(['steps', 'autoActions'])->latest('started_at')->first();
    }

    public function paginate(int $perPage = 20): LengthAwarePaginator
    {
        return OrchestrationRun::query()
            ->with(['steps', 'autoActions'])
            ->latest('started_at')
            ->paginate($perPage);
    }
}
