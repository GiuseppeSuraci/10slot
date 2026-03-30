<?php

namespace App\Services\Ingest;

use App\Enums\DataQualityIssueStatus;
use App\Enums\DataQualityIssueType;
use App\Enums\DataQualitySeverity;
use App\Models\DataSource;
use App\Models\SourceGapReport;
use App\Models\SourceSyncRun;
use App\Repositories\SourceGapReportRepository;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class GapDetectionService
{
    public function __construct(
        private readonly SourceGapReportRepository $sourceGapReportRepository,
    ) {
    }

    /**
     * @param  Collection<int, array{draw_ts:string}>  $draws
     * @return array{gap_count:int,gaps:array<int, array<string, mixed>>}
     */
    public function detect(DataSource $dataSource, SourceSyncRun $syncRun, Collection $draws): array
    {
        $ordered = $draws->sortBy('draw_ts')->values();
        $gaps = [];

        for ($index = 1; $index < $ordered->count(); $index++) {
            $previous = CarbonImmutable::parse($ordered[$index - 1]['draw_ts']);
            $current = CarbonImmutable::parse($ordered[$index]['draw_ts']);
            $diffMinutes = $previous->diffInMinutes($current);

            if ($diffMinutes > 5) {
                $expectedDraws = max(0, (int) floor($diffMinutes / 5) - 1);
                $gapPayload = [
                    'gap_start_ts' => $previous->addMinutes(5)->toIso8601String(),
                    'gap_end_ts' => $current->subMinutes(5)->toIso8601String(),
                    'expected_draws_count' => $expectedDraws,
                    'missing_draws_count' => $expectedDraws,
                    'actual_interval_minutes' => $diffMinutes,
                ];

                $report = SourceGapReport::query()->create([
                    'id' => (string) Str::uuid(),
                    'data_source_id' => $dataSource->id,
                    'source_sync_run_id' => $syncRun->id,
                    'gap_start_ts' => $gapPayload['gap_start_ts'],
                    'gap_end_ts' => $gapPayload['gap_end_ts'],
                    'expected_draws_count' => $expectedDraws,
                    'missing_draws_count' => $expectedDraws,
                    'status' => DataQualityIssueStatus::Open->value,
                    'payload_json' => $gapPayload,
                ]);

                $gaps[] = array_merge($gapPayload, ['gap_report_id' => $report->id]);
            }
        }

        return [
            'gap_count' => count($gaps),
            'gaps' => $gaps,
        ];
    }

    public function latestOpenForSource(int $dataSourceId): ?SourceGapReport
    {
        return $this->sourceGapReportRepository->latestOpenForSource($dataSourceId);
    }
}
