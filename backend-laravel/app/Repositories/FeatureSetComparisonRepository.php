<?php

namespace App\Repositories;

use App\Models\FeatureSetComparison;

class FeatureSetComparisonRepository
{
    public function findOrFail(string $id): FeatureSetComparison
    {
        return FeatureSetComparison::query()
            ->with(['primaryFeatureSetVersion', 'secondaryFeatureSetVersion'])
            ->findOrFail($id);
    }
}
