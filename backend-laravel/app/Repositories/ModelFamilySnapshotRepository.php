<?php

namespace App\Repositories;

use App\Models\ModelFamilySnapshot;

class ModelFamilySnapshotRepository
{
    public function create(array $payload): ModelFamilySnapshot
    {
        return ModelFamilySnapshot::query()->create($payload);
    }
}
