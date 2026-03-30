<?php

namespace App\Repositories;

use App\Models\FeatureBuildRun;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class FeatureBuildRunRepository
{
    public function paginate(int $perPage = 20): LengthAwarePaginator
    {
        return FeatureBuildRun::query()
            ->with('featureSetVersion')
            ->latest('started_at')
            ->paginate($perPage);
    }

    public function findOrFail(string $id): FeatureBuildRun
    {
        return FeatureBuildRun::query()
            ->with('featureSetVersion')
            ->findOrFail($id);
    }
}
