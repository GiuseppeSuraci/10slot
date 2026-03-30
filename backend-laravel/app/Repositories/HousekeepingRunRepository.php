<?php

namespace App\Repositories;

use App\Models\HousekeepingRun;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class HousekeepingRunRepository
{
    public function create(array $attributes): HousekeepingRun
    {
        return HousekeepingRun::query()->create($attributes);
    }

    public function latest(): ?HousekeepingRun
    {
        return HousekeepingRun::query()->latest('started_at')->first();
    }

    public function paginate(int $perPage = 20): LengthAwarePaginator
    {
        return HousekeepingRun::query()->latest('started_at')->paginate($perPage);
    }
}
