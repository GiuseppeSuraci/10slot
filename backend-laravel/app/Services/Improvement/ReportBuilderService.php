<?php

namespace App\Services\Improvement;

use App\Models\BacktestRun;
use App\Models\ImprovementEvent;
use App\Models\RunComparison;
use App\Models\RunReport;
use App\Repositories\RunReportRepository;

class ReportBuilderService
{
    public function __construct(
        private readonly RunReportRepository $runReportRepository,
    ) {
    }

    public function buildBacktestReport(BacktestRun $run, RunComparison $comparison, ImprovementEvent $event): RunReport
    {
        $summary = [
            'identity' => [
                'run_id' => $run->id,
                'feature_set' => $run->featureSetVersion?->code,
                'feature_build_run_id' => $run->feature_build_run_id,
                'window_strategy' => $run->window_strategy,
                'total_windows' => $run->windows->count(),
                'created_at' => $run->created_at?->toIso8601String(),
            ],
            'aggregate_performance' => [
                'metrics' => $run->aggregate_metrics ?? [],
                'benchmark_comparison' => $run->benchmark_comparison ?? [],
            ],
            'window_stability' => [
                'best_window' => $comparison->comparison_json['stability']['best_window_hit_rate_top_20'] ?? null,
                'worst_window' => $comparison->comparison_json['stability']['worst_window_hit_rate_top_20'] ?? null,
                'spread' => $comparison->comparison_json['stability']['window_spread'] ?? null,
                'consistency' => $comparison->comparison_json['stability']['window_consistency_ratio'] ?? null,
                'stability_score' => $comparison->comparison_json['stability']['stability_score'] ?? null,
            ],
            'comparison' => [
                'previous_comparable_run' => $comparison->secondary_run_id,
                'delta_metrics' => $comparison->comparison_json['delta_metrics'] ?? [],
                'classification' => $comparison->comparison_json['classification'] ?? null,
                'significance' => $comparison->comparison_json['significance'] ?? null,
                'confidence_score' => $comparison->comparison_json['confidence_score'] ?? null,
            ],
            'health_flags' => $comparison->comparison_json['health_flags'] ?? [],
            'decision_hint' => $comparison->comparison_json['decision_hint'] ?? 'continue_testing',
            'deterministic_summary' => [
                'label' => $event->event_type,
                'message' => sprintf(
                    'Run %s classified as %s with significance %s.',
                    $run->id,
                    $event->event_type,
                    $event->significance
                ),
            ],
        ];

        return $this->runReportRepository->upsertForRun(
            runType: 'backtest',
            runId: $run->id,
            reportKind: 'technical_summary',
            summaryJson: $summary,
        );
    }
}
