<?php

namespace App\Services\Governance;

use App\DTOs\Governance\DriftAnalysisResultData;
use App\Enums\DriftAlertLevel;
use App\Enums\DriftAlertType;
use App\Models\ActiveModelRegistry;
use App\Repositories\ModelRegistryRepository;
use App\Repositories\PerformanceSnapshotRepository;
use App\Repositories\RunReportRepository;

class DriftAnalysisService
{
    public function __construct(
        private readonly ModelRegistryRepository $modelRegistryRepository,
        private readonly PerformanceSnapshotRepository $performanceSnapshotRepository,
        private readonly RunReportRepository $runReportRepository,
        private readonly PolicyCenterService $policyCenterService,
    ) {
    }

    public function analyze(ActiveModelRegistry $activeModel): DriftAnalysisResultData
    {
        $policies = $this->policyCenterService->group('monitoring');
        $model = $activeModel->modelRegistry;
        $latestBacktest = $this->modelRegistryRepository->latestBacktestForModel($model);
        $baseline = $activeModel->baseline_metrics_json['summary'] ?? [];
        $recentSnapshots = $this->performanceSnapshotRepository->latestTrend('backtest', (int) ($policies['drift_minimum_recent_snapshots'] ?? 3));
        $recentTop20 = (float) round($recentSnapshots->avg(fn ($snapshot) => (float) (($snapshot->key_metrics_json['avg_hit_rate_top_20'] ?? 0.0))), 4);
        $recentBenchmark = (float) round($recentSnapshots->avg(fn ($snapshot) => (float) (($snapshot->key_metrics_json['benchmark_avg_delta_top_20'] ?? 0.0))), 4);
        $baselineTop20 = (float) ($baseline['avg_hit_rate_top_20'] ?? $latestBacktest?->aggregate_metrics['avg_hit_rate_top_20'] ?? 0.0);
        $baselineBenchmark = (float) ($baseline['benchmark_avg_delta_top_20'] ?? $latestBacktest?->aggregate_metrics['benchmark_avg_delta_top_20'] ?? 0.0);

        $latestReport = $latestBacktest ? $this->runReportRepository->findForRun('backtest', $latestBacktest->id) : null;
        $recentConfidenceTrend = (float) ($latestReport?->summary_json['comparison']['confidence_score'] ?? 0.0);
        $deltaTop20 = round($recentTop20 - $baselineTop20, 4);
        $deltaBenchmark = round($recentBenchmark - $baselineBenchmark, 4);
        $degradationScore = round(max(0, abs(min(0, $deltaTop20)) + abs(min(0, $deltaBenchmark))), 4);

        $warningThreshold = (float) ($policies['drift_warning_delta_top20'] ?? -0.03);
        $criticalThreshold = (float) ($policies['drift_critical_delta_top20'] ?? -0.08);

        $level = DriftAlertLevel::Info->value;
        $type = DriftAlertType::PerformanceDegradation->value;
        if ($deltaTop20 <= $criticalThreshold || $deltaBenchmark <= $criticalThreshold || ($recentConfidenceTrend < 0.30 && $degradationScore > 0.10)) {
            $level = DriftAlertLevel::Critical->value;
            $type = DriftAlertType::PersistentRegression->value;
        } elseif ($deltaTop20 <= $warningThreshold || $deltaBenchmark <= $warningThreshold || $recentConfidenceTrend < 0.50) {
            $level = DriftAlertLevel::Warning->value;
            $type = DriftAlertType::BenchmarkDrift->value;
        }

        return new DriftAnalysisResultData(
            alertLevel: $level,
            alertType: $type,
            observedMetrics: [
                'recent_avg_hit_rate_top_20' => $recentTop20,
                'recent_benchmark_delta_top_20' => $recentBenchmark,
                'recent_confidence_trend' => $recentConfidenceTrend,
            ],
            baselineMetrics: [
                'baseline_avg_hit_rate_top_20' => $baselineTop20,
                'baseline_benchmark_delta_top_20' => $baselineBenchmark,
            ],
            delta: [
                'delta_top20' => $deltaTop20,
                'delta_benchmark_top20' => $deltaBenchmark,
            ],
            recommendation: [],
            degradationScore: $degradationScore,
        );
    }
}
