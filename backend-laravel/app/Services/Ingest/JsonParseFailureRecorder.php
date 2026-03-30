<?php

namespace App\Services\Ingest;

use App\Enums\DataQualityIssueStatus;
use App\Enums\DataQualityIssueType;
use App\Enums\DataQualitySeverity;
use App\Models\DataQualityIssue;
use App\Models\DataSource;
use App\Services\AuditLogService;
use Illuminate\Support\Str;

class JsonParseFailureRecorder
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {
    }

    /**
     * @param  array<string, mixed>|null  $payload
     */
    public function record(
        DataSource $dataSource,
        ?string $sourceSyncRunId,
        DataQualityIssueType $issueType,
        DataQualitySeverity $severity,
        string $summary,
        ?string $drawTs = null,
        ?string $issueKey = null,
        ?array $payload = null,
    ): DataQualityIssue {
        $issue = DataQualityIssue::query()->create([
            'id' => (string) Str::uuid(),
            'data_source_id' => $dataSource->id,
            'source_sync_run_id' => $sourceSyncRunId,
            'issue_type' => $issueType->value,
            'severity' => $severity->value,
            'draw_ts' => $drawTs,
            'issue_key' => $issueKey,
            'summary' => $summary,
            'payload_json' => $payload,
            'status' => DataQualityIssueStatus::Open->value,
            'detected_at' => now(),
        ]);

        $this->auditLogService->log(
            action: 'ingest.json_parse_failure_recorded',
            entityType: 'data_quality_issue',
            entityId: $issue->id,
            after: $issue->toArray(),
            context: ['data_source_id' => $dataSource->id, 'source_sync_run_id' => $sourceSyncRunId],
        );

        return $issue;
    }
}
