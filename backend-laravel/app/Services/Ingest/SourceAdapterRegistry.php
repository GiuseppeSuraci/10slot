<?php

namespace App\Services\Ingest;

use App\Contracts\SourceAdapterInterface;
use App\Models\DataSource;
use App\Services\Ingest\Importers\LocalCsvImporter;
use App\Services\Ingest\Importers\LocalJsonImporter;
use RuntimeException;

class SourceAdapterRegistry
{
    public function __construct(
        private readonly LocalJsonImporter $localJsonImporter,
        private readonly LocalCsvImporter $localCsvImporter,
        private readonly OfficialSourceAdapter $officialSourceAdapter,
        private readonly OfficialJsonPostSourceAdapter $officialJsonPostSourceAdapter,
    ) {
    }

    public function forDataSource(DataSource $dataSource): SourceAdapterInterface
    {
        return match ($dataSource->source_type) {
            'local_json' => $this->localJsonImporter,
            'local_csv' => $this->localCsvImporter,
            'official_web_json' => $this->officialJsonPostSourceAdapter,
            'official_http_json', 'official' => $this->officialSourceAdapter,
            default => throw new RuntimeException('Unsupported data source type: '.$dataSource->source_type),
        };
    }
}
