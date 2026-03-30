<?php

namespace App\Services\Ingest;

use App\Enums\DataSourceHealthStatus;
use App\Models\DataSource;
use App\Models\DataSourceHealthCheck;
use App\Repositories\DataQualityIssueRepository;
use App\Services\AuditLogService;
use Illuminate\Support\Str;

class SourceHealthService
{
    public function __construct(
        private readonly SourceAdapterRegistry $sourceAdapterRegistry,
        private readonly DataQualityIssueRepository $dataQualityIssueRepository,
        private readonly AuditLogService $auditLogService,
    ) {
    }

    public function check(DataSource $dataSource): DataSourceHealthCheck
    {
        $result = $this->sourceAdapterRegistry->forDataSource($dataSource)->validateAvailability($dataSource);

        $healthCheck = DataSourceHealthCheck::query()->create([
            'id' => (string) Str::uuid(),
            'data_source_id' => $dataSource->id,
            'status' => $result['status'] ?? DataSourceHealthStatus::Unavailable->value,
            'latency_ms' => $result['latency_ms'] ?? null,
            'details_json' => $result['details'] ?? [],
            'checked_at' => now(),
        ]);

        $this->auditLogService->log(
            action: 'data_source.health_check',
            entityType: 'data_source_health_check',
            entityId: $healthCheck->id,
            after: $healthCheck->toArray(),
            context: ['data_source_id' => $dataSource->id],
        );

        return $healthCheck;
    }

    /**
     * @return array<string, mixed>
     */
    public function probeJson(DataSource $dataSource): array
    {
        $healthCheck = $this->check($dataSource);
        $details = $healthCheck->details_json ?? [];

        return [
            'availability' => $healthCheck->status,
            'parser_version' => $details['parser_version'] ?? null,
            'compatibility_score' => $details['compatibility_score'] ?? 0,
            'preview_count' => $details['preview_count'] ?? 0,
            'warnings' => $details['warnings'] ?? [],
            'sample_progressivi_found' => $details['sample_progressivi_found'] ?? [],
            'health_check' => $healthCheck,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function parserStatus(DataSource $dataSource): array
    {
        $latestHealth = DataSourceHealthCheck::query()
            ->where('data_source_id', $dataSource->id)
            ->latest('checked_at')
            ->first();

        $lastParseError = $this->dataQualityIssueRepository->latestForSourceAndTypes($dataSource->id, [
            'parse_failure',
            'format_changed',
            'source_payload_check',
        ]);

        $details = $latestHealth?->details_json ?? [];

        return [
            'adapter' => $dataSource->parse_config['adapter'] ?? $dataSource->source_type,
            'parser_strategy' => $dataSource->parse_config['parser_strategy'] ?? null,
            'last_successful_parse' => $latestHealth && in_array($latestHealth->status, [
                DataSourceHealthStatus::Healthy->value,
                DataSourceHealthStatus::Online->value,
                DataSourceHealthStatus::Degraded->value,
            ], true) ? $latestHealth->checked_at : null,
            'last_parse_error' => $lastParseError,
            'health_status' => $latestHealth?->status,
            'reliability_level' => $details['reliability_level'] ?? ($dataSource->parse_config['reliability_level'] ?? null),
            'parser_version' => $details['parser_version'] ?? null,
            'compatibility_score' => $details['compatibility_score'] ?? null,
        ];
    }
}
