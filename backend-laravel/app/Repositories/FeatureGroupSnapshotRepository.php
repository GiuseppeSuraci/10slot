<?php

namespace App\Repositories;

use App\Models\FeatureGroupSnapshot;

class FeatureGroupSnapshotRepository
{
    public function create(array $attributes): FeatureGroupSnapshot
    {
        return FeatureGroupSnapshot::query()->create($attributes);
    }
}
