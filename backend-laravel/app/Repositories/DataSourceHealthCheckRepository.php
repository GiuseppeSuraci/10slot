<?php

namespace App\Repositories;

use App\Models\DataSourceHealthCheck;

class DataSourceHealthCheckRepository
{
    public function latestForSource(int $dataSourceId): ?DataSourceHealthCheck
    {
        return DataSourceHealthCheck::query()->where('data_source_id', $dataSourceId)->latest('checked_at')->first();
    }
}
