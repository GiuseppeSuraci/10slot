<?php

namespace App\Repositories;

use App\Models\SourceGapReport;

class SourceGapReportRepository
{
    public function latestOpenForSource(int $dataSourceId): ?SourceGapReport
    {
        return SourceGapReport::query()
            ->where('data_source_id', $dataSourceId)
            ->where('status', 'open')
            ->latest('gap_start_ts')
            ->first();
    }

    public function listLatest(int $perPage = 20)
    {
        return SourceGapReport::query()->with('dataSource')->latest('created_at')->paginate($perPage);
    }

    public function findOrFail(string $id): SourceGapReport
    {
        return SourceGapReport::query()->findOrFail($id);
    }
}
