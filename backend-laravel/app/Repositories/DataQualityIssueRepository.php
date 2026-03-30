<?php

namespace App\Repositories;

use App\Models\DataQualityIssue;

class DataQualityIssueRepository
{
    public function paginated(int $perPage = 20)
    {
        return DataQualityIssue::query()->with(['dataSource', 'sourceSyncRun'])->latest('detected_at')->paginate($perPage);
    }

    public function findOrFail(string $id): DataQualityIssue
    {
        return DataQualityIssue::query()->with(['dataSource', 'sourceSyncRun'])->findOrFail($id);
    }

    public function openCount(): int
    {
        return DataQualityIssue::query()->where('status', 'open')->count();
    }

    public function criticalOpenCount(): int
    {
        return DataQualityIssue::query()->where('status', 'open')->where('severity', 'critical')->count();
    }

    public function latestForSourceAndTypes(int $dataSourceId, array $issueTypes): ?DataQualityIssue
    {
        return DataQualityIssue::query()
            ->where('data_source_id', $dataSourceId)
            ->whereIn('issue_type', $issueTypes)
            ->latest('detected_at')
            ->first();
    }
}
