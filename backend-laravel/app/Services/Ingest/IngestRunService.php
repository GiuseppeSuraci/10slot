<?php

namespace App\Services\Ingest;

use App\Enums\IngestStatus;
use App\Models\DataSource;
use App\Models\IngestRun;
use Illuminate\Support\Str;

class IngestRunService
{
    /**
     * @param  array<string, mixed>  $meta
     */
    public function start(DataSource $dataSource, string $runType, array $meta = []): IngestRun
    {
        return IngestRun::query()->create([
            'id' => (string) Str::uuid(),
            'data_source_id' => $dataSource->id,
            'run_type' => $runType,
            'started_at' => now(),
            'status' => IngestStatus::Running->value,
            'meta' => $meta,
        ]);
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    public function complete(
        IngestRun $ingestRun,
        int $fetchedCount,
        int $insertedCount,
        int $rejectedCount,
        int $duplicateCount,
        array $meta = [],
        ?string $errorSummary = null,
    ): IngestRun {
        $status = $rejectedCount > 0 ? IngestStatus::CompletedWithWarnings->value : IngestStatus::Completed->value;

        $ingestRun->update([
            'finished_at' => now(),
            'status' => $status,
            'fetched_count' => $fetchedCount,
            'inserted_count' => $insertedCount,
            'rejected_count' => $rejectedCount,
            'updated_count' => $duplicateCount,
            'error_summary' => $errorSummary,
            'meta' => array_merge($ingestRun->meta ?? [], $meta),
        ]);

        return $ingestRun->refresh();
    }
}
