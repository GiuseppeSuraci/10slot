<?php

namespace App\Repositories;

use App\Models\FeatureValue;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class FeatureValueRepository
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters, int $perPage = 50): LengthAwarePaginator
    {
        return FeatureValue::query()
            ->with(['featureSetVersion', 'featureBuildRun'])
            ->when(isset($filters['feature_build_run_id']), fn ($query) => $query->where('feature_build_run_id', $filters['feature_build_run_id']))
            ->when(isset($filters['draw_id']), fn ($query) => $query->where('draw_id', (int) $filters['draw_id']))
            ->when(isset($filters['number']), fn ($query) => $query->where('number', (int) $filters['number']))
            ->when(isset($filters['dataset_role']), fn ($query) => $query->where('dataset_role', $filters['dataset_role']))
            ->latest('generated_at')
            ->paginate($perPage);
    }

    public function findOrFail(int $id): FeatureValue
    {
        return FeatureValue::query()
            ->with(['featureSetVersion', 'featureBuildRun', 'draw'])
            ->findOrFail($id);
    }
}
