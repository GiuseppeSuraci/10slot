<?php

namespace App\Repositories;

use App\Models\OrchestrationStep;

class OrchestrationStepRepository
{
    public function create(array $attributes): OrchestrationStep
    {
        return OrchestrationStep::query()->create($attributes);
    }
}
