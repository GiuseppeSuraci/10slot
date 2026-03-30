<?php

namespace App\Services\Ingest;

class BackfillService
{
    public function __construct(
        private readonly SourceSyncService $sourceSyncService,
    ) {
    }

    /**
     * @param  array<string, mixed>  $meta
     * @return array<string, mixed>
     */
    public function backfill(int $dataSourceId, string $startTs, string $endTs, array $meta = []): array
    {
        return $this->sourceSyncService->backfill($dataSourceId, $startTs, $endTs, $meta);
    }

    /**
     * @param  array<string, mixed>  $meta
     * @return array<string, mixed>
     */
    public function gapBackfill(int $dataSourceId, ?string $gapReportId = null, ?string $startTs = null, ?string $endTs = null, array $meta = []): array
    {
        return $this->sourceSyncService->gapBackfill($dataSourceId, $gapReportId, $startTs, $endTs, $meta);
    }
}
