<?php

namespace App\Repositories;

use App\Models\TrainingModelRanking;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class TrainingModelRankingRepository
{
    public function paginate(int $perPage = 20): LengthAwarePaginator
    {
        return TrainingModelRanking::query()
            ->with(['championTrainingRun.featureSetVersion', 'featureSetVersion'])
            ->latest()
            ->paginate($perPage);
    }

    public function findOrFail(string $id): TrainingModelRanking
    {
        return TrainingModelRanking::query()
            ->with(['championTrainingRun.featureSetVersion', 'featureSetVersion'])
            ->findOrFail($id);
    }
}
