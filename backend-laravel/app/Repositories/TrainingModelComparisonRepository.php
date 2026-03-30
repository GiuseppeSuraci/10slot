<?php

namespace App\Repositories;

use App\Models\TrainingModelComparison;

class TrainingModelComparisonRepository
{
    public function findOrFail(string $id): TrainingModelComparison
    {
        return TrainingModelComparison::query()
            ->with(['primaryTrainingRun.featureSetVersion', 'secondaryTrainingRun.featureSetVersion', 'championTrainingRun'])
            ->findOrFail($id);
    }
}
