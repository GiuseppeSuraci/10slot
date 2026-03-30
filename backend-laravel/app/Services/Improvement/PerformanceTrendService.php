<?php

namespace App\Services\Improvement;

use App\Repositories\BacktestRunRepository;
use App\Repositories\ImprovementEventRepository;
use App\Repositories\PerformanceSnapshotRepository;

class PerformanceTrendService
{
    public function __construct(
        private readonly BacktestRunRepository $backtestRunRepository,
        private readonly ImprovementEventRepository $improvementEventRepository,
        private readonly PerformanceSnapshotRepository $performanceSnapshotRepository,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function dashboard(): array
    {
        $latestRun = $this->backtestRunRepository->latest();
        $bestHistoricalRun = $this->backtestRunRepository->bestHistorical();
        $latestEvent = $this->improvementEventRepository->latest();

        return [
            'total_backtest_runs' => $this->backtestRunRepository->count(),
            'latest_run_summary' => $latestRun ? $this->backtestRunRepository->summarizeForDashboard($latestRun) : null,
            'best_historical_run_summary' => $bestHistoricalRun ? $this->backtestRunRepository->summarizeForDashboard($bestHistoricalRun) : null,
            'latest_improvement_event' => $latestEvent,
            'classification_counts' => $this->improvementEventRepository->classificationCounts(),
            'trend_last_runs' => $this->backtestRunRepository->latestWithComparisons(8)->map(
                fn ($run) => $this->backtestRunRepository->summarizeForDashboard($run)
            )->values(),
            'latest_health_flags' => $latestEvent?->summary_json['health_flags'] ?? [],
            'recent_snapshots' => $this->performanceSnapshotRepository->latestTrend('backtest', 8),
        ];
    }
}
