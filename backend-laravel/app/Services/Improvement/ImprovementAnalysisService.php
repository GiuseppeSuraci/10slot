<?php

namespace App\Services\Improvement;

use App\DTOs\Improvement\ImprovementAnalysisResultData;
use App\DTOs\Improvement\RunComparisonRequestData;
use App\Models\BacktestRun;
use App\Repositories\BacktestRunRepository;
use App\Repositories\ImprovementEventRepository;
use App\Repositories\PerformanceSnapshotRepository;
use App\Services\AuditLogService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ImprovementAnalysisService
{
    public function __construct(
        private readonly BacktestRunRepository $backtestRunRepository,
        private readonly RunComparisonService $runComparisonService,
        private readonly ImprovementEventRepository $improvementEventRepository,
        private readonly PerformanceSnapshotRepository $performanceSnapshotRepository,
        private readonly ReportBuilderService $reportBuilderService,
        private readonly AuditLogService $auditLogService,
    ) {
    }

    public function analyzeBacktestRun(string $runId, string $comparisonScope = 'previous_comparable'): ImprovementAnalysisResultData
    {
        $run = $this->backtestRunRepository->findForAnalysis($runId);

        $comparison = $this->runComparisonService->create(new RunComparisonRequestData(
            primaryRunId: $runId,
            secondaryRunId: null,
            comparisonScope: $comparisonScope,
        ));

        $event = $this->improvementEventRepository->create([
            'id' => (string) Str::uuid(),
            'candidate_id' => null,
            'previous_run_id' => $comparison->secondary_run_id,
            'current_run_id' => $run->id,
            'event_type' => $comparison->comparison_json['classification'],
            'significance' => $comparison->comparison_json['significance'],
            'summary_json' => [
                'comparison_id' => $comparison->id,
                'comparison_scope' => $comparison->comparison_scope,
                'classification' => $comparison->comparison_json['classification'],
                'significance' => $comparison->comparison_json['significance'],
                'confidence_score' => $comparison->comparison_json['confidence_score'],
                'health_flags' => $comparison->comparison_json['health_flags'] ?? [],
                'decision_hint' => $comparison->comparison_json['decision_hint'] ?? 'continue_testing',
                'delta_metrics' => $comparison->comparison_json['delta_metrics'] ?? [],
            ],
        ]);

        $this->performanceSnapshotRepository->create([
            'id' => (string) Str::uuid(),
            'source_run_type' => 'backtest',
            'source_run_id' => $run->id,
            'snapshot_date' => now()->toDateString(),
            'key_metrics_json' => $run->aggregate_metrics ?? [],
            'stability_json' => $comparison->comparison_json['stability'] ?? [],
            'benchmark_position_json' => $comparison->comparison_json['benchmark_position'] ?? [],
        ]);

        $report = $this->reportBuilderService->buildBacktestReport($run, $comparison, $event);

        $this->auditLogService->log(
            action: 'improvement.analysis.generated',
            entityType: 'backtest_run',
            entityId: $run->id,
            after: [
                'comparison_id' => $comparison->id,
                'event_id' => $event->id,
                'report_id' => $report->id,
            ],
            context: [
                'classification' => $comparison->comparison_json['classification'],
                'significance' => $comparison->comparison_json['significance'],
            ],
        );

        Log::info('improvement.analysis.generated', [
            'backtest_run_id' => $run->id,
            'comparison_id' => $comparison->id,
            'classification' => $comparison->comparison_json['classification'],
            'significance' => $comparison->comparison_json['significance'],
        ]);

        return new ImprovementAnalysisResultData($comparison, $event, $report);
    }

    public function ensureBacktestReport(string $runId): \App\Models\RunReport
    {
        $report = app(\App\Repositories\RunReportRepository::class)->findForRun('backtest', $runId);

        if ($report !== null) {
            return $report;
        }

        return $this->analyzeBacktestRun($runId)->report;
    }
}
