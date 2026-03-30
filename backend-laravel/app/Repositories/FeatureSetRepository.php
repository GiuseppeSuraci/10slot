<?php

namespace App\Repositories;

use App\Models\FeatureSetVersion;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class FeatureSetRepository
{
    public function paginate(int $perPage = 20): LengthAwarePaginator
    {
        return FeatureSetVersion::query()
            ->latest()
            ->paginate($perPage);
    }

    public function findOrFail(int $id): FeatureSetVersion
    {
        return FeatureSetVersion::query()->findOrFail($id);
    }
}
