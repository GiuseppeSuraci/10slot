<?php

namespace App\Repositories;

use App\Models\SourceSyncCheckpoint;

class SourceSyncCheckpointRepository
{
    public function findBySourceAndType(int $dataSourceId, string $type): ?SourceSyncCheckpoint
    {
        return SourceSyncCheckpoint::query()
            ->where('data_source_id', $dataSourceId)
            ->where('checkpoint_type', $type)
            ->first();
    }
}
