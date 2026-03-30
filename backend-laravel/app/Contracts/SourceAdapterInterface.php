<?php

namespace App\Contracts;

use App\DTOs\Ingest\IngestDrawBatchData;
use App\Models\DataSource;

interface SourceAdapterInterface
{
    /**
     * @param  array<string, mixed>  $input
     */
    public function parse(array $input): IngestDrawBatchData;

    /**
     * @return array<string, mixed>
     */
    public function fetchRange(DataSource $dataSource, ?string $startTs, ?string $endTs, array $context = []): array;

    /**
     * @return array<string, mixed>
     */
    public function fetchLatest(DataSource $dataSource, array $context = []): array;

    /**
     * @return array<string, mixed>
     */
    public function fetchByDateAndProgressivo(DataSource $dataSource, string $date, int $progressivo, array $context = []): array;

    /**
     * @return array<string, mixed>
     */
    public function validateAvailability(DataSource $dataSource): array;

    /**
     * @param  array<string, mixed>  $rawPayload
     */
    public function normalizePayload(array $rawPayload, DataSource $dataSource): IngestDrawBatchData;

    /**
     * @return array<string, mixed>
     */
    public function getSourceCapabilities(): array;
}
