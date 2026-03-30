<?php

namespace App\Repositories;

use App\Models\TrainingRun;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class TrainingRunRepository
{
    public function paginate(int $perPage = 20, ?string $algorithmFamily = null): LengthAwarePaginator
    {
        return TrainingRun::query()
            ->with(['featureSetVersion', 'featureBuildRun', 'modelRegistry'])
            ->when($algorithmFamily, fn ($query) => $query->where('algorithm_family', $algorithmFamily))
            ->latest('started_at')
            ->paginate($perPage);
    }

    public function findOrFail(string $id): TrainingRun
    {
        return TrainingRun::query()
            ->with(['featureSetVersion', 'featureBuildRun', 'modelRegistry', 'audits'])
            ->findOrFail($id);
    }
}
