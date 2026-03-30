<?php

namespace App\Services\Ingest;

use App\DTOs\Ingest\IngestDrawItemData;
use App\Enums\DataQualityIssueStatus;
use App\Enums\DataQualityIssueType;
use App\Enums\DataQualitySeverity;
use App\Models\DataQualityIssue;
use App\Models\DataSource;
use App\Models\SourceSyncRun;
use App\Services\AuditLogService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class DataQualityService
{
    public function __construct(
        private readonly GapDetectionService $gapDetectionService,
        private readonly AuditLogService $auditLogService,
    ) {
    }

    /**
     * @param  Collection<int, IngestDrawItemData>  $items
     * @param  array<int, array{draw_id:int|null,draw_ts:string|null,errors:array<int,string>,source_payload:array<string,mixed>,row_checksum:string}>  $validationResults
     * @return array<string, mixed>
     */
    public function evaluate(DataSource $dataSource, SourceSyncRun $syncRun, Collection $items, array $validationResults): array
    {
        $issues = [];
        $duplicateChecksumMap = [];
        $orderedRows = collect();

        foreach ($validationResults as $result) {
            $drawTs = $result['draw_ts'];
            if ($drawTs !== null) {
                try {
                    CarbonImmutable::parse($drawTs);
                    $orderedRows->push(['draw_ts' => $drawTs]);
                } catch (\Throwable) {
                    $issues[] = $this->createIssue(
                        dataSource: $dataSource,
                        syncRun: $syncRun,
                        issueType: DataQualityIssueType::TemporalOrder,
                        severity: DataQualitySeverity::Critical,
                        summary: 'draw_timestamp is invalid',
                        drawTs: null,
                        payload: $result['source_payload'],
                        issueKey: $result['row_checksum'],
                    );
                }
            }

            foreach ($result['errors'] as $error) {
                $issueType = str_contains($error, '20 items') ? DataQualityIssueType::DrawCount
                    : (str_contains($error, 'between 1 and 90') ? DataQualityIssueType::Range
                    : (str_contains($error, 'unique') ? DataQualityIssueType::Uniqueness : DataQualityIssueType::Payload));

                $issues[] = $this->createIssue(
                    dataSource: $dataSource,
                    syncRun: $syncRun,
                    issueType: $issueType,
                    severity: DataQualitySeverity::Critical,
                    summary: $error,
                    drawTs: $drawTs,
                    payload: $result['source_payload'],
                    issueKey: $result['row_checksum'],
                );
            }

            $checksum = $result['row_checksum'];
            $duplicateChecksumMap[$checksum] = ($duplicateChecksumMap[$checksum] ?? 0) + 1;
            if ($duplicateChecksumMap[$checksum] > 1) {
                $issues[] = $this->createIssue(
                    dataSource: $dataSource,
                    syncRun: $syncRun,
                    issueType: DataQualityIssueType::Duplicate,
                    severity: DataQualitySeverity::Warning,
                    summary: 'Duplicate payload checksum detected in source batch.',
                    drawTs: $drawTs,
                    payload: $result['source_payload'],
                    issueKey: $checksum,
                );
            }
        }

        $gapResult = $this->gapDetectionService->detect($dataSource, $syncRun, $orderedRows->filter(fn (array $row) => ! empty($row['draw_ts'])));
        foreach ($gapResult['gaps'] as $gap) {
            $issues[] = $this->createIssue(
                dataSource: $dataSource,
                syncRun: $syncRun,
                issueType: DataQualityIssueType::Gap,
                severity: DataQualitySeverity::Warning,
                summary: 'Detected a gap in the expected 5-minute draw cadence.',
                drawTs: $gap['gap_start_ts'],
                payload: $gap,
                issueKey: $gap['gap_report_id'],
            );
        }

        $issueCounts = collect($issues)->countBy(fn (DataQualityIssue $issue) => $issue->severity);
        $qualityScore = max(
            0.0,
            round(
                1.0
                - ($issueCounts[DataQualitySeverity::Warning->value] ?? 0) * 0.05
                - ($issueCounts[DataQualitySeverity::Critical->value] ?? 0) * 0.20,
                4
            )
        );

        return [
            'quality_score' => $qualityScore,
            'issues_created' => count($issues),
            'gap_count' => $gapResult['gap_count'],
            'summary' => [
                'warning_count' => $issueCounts[DataQualitySeverity::Warning->value] ?? 0,
                'critical_count' => $issueCounts[DataQualitySeverity::Critical->value] ?? 0,
                'info_count' => $issueCounts[DataQualitySeverity::Info->value] ?? 0,
                'gaps' => $gapResult['gaps'],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>|null  $payload
     */
    private function createIssue(
        DataSource $dataSource,
        SourceSyncRun $syncRun,
        DataQualityIssueType $issueType,
        DataQualitySeverity $severity,
        string $summary,
        ?string $drawTs = null,
        ?array $payload = null,
        ?string $issueKey = null,
    ): DataQualityIssue {
        $issue = DataQualityIssue::query()->create([
            'id' => (string) Str::uuid(),
            'data_source_id' => $dataSource->id,
            'source_sync_run_id' => $syncRun->id,
            'issue_type' => $issueType->value,
            'severity' => $severity->value,
            'draw_ts' => $drawTs ? CarbonImmutable::parse($drawTs) : null,
            'issue_key' => $issueKey,
            'summary' => $summary,
            'payload_json' => $payload,
            'status' => DataQualityIssueStatus::Open->value,
            'detected_at' => now(),
        ]);

        $this->auditLogService->log(
            action: 'data_quality.issue_created',
            entityType: 'data_quality_issue',
            entityId: $issue->id,
            after: $issue->toArray(),
            context: ['source_sync_run_id' => $syncRun->id, 'data_source_id' => $dataSource->id],
        );

        return $issue;
    }
}
