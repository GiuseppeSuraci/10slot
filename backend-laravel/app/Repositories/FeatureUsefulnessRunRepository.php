<?php

namespace App\Repositories;

use App\Models\FeatureUsefulnessRun;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class FeatureUsefulnessRunRepository
{
    public function paginate(int $perPage = 20): LengthAwarePaginator
    {
        return FeatureUsefulnessRun::query()->with(['featureSetVersion'])->latest()->paginate($perPage);
    }

    public function findOrFail(string $id): FeatureUsefulnessRun
    {
        return FeatureUsefulnessRun::query()->with(['featureSetVersion', 'items'])->findOrFail($id);
    }
}
