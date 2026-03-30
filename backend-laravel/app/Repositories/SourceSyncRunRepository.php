<?php

namespace App\Repositories;

use App\Models\SourceSyncRun;

class SourceSyncRunRepository
{
    public function latestForSource(int $dataSourceId): ?SourceSyncRun
    {
        return SourceSyncRun::query()->where('data_source_id', $dataSourceId)->latest('started_at')->first();
    }

    public function paginated(int $perPage = 20)
    {
        return SourceSyncRun::query()->with('dataSource')->latest('started_at')->paginate($perPage);
    }

    public function findOrFail(string $id): SourceSyncRun
    {
        return SourceSyncRun::query()->with('dataSource')->findOrFail($id);
    }
}
