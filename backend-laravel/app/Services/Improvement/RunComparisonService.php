<?php

namespace App\Services\Improvement;

use App\DTOs\Improvement\RunComparisonRequestData;
use App\Enums\ComparisonScopeType;
use App\Models\BacktestRun;
use App\Models\RunComparison;
use App\Repositories\BacktestRunRepository;
use App\Repositories\RunComparisonRepository;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class RunComparisonService
{
    public function __construct(
        private readonly BacktestRunRepository $backtestRunRepository,
        private readonly RunComparisonRepository $runComparisonRepository,
        private readonly BacktestImprovementClassifier $classifier,
        private readonly RunHealthService $runHealthService,
    ) {
    }

    public function create(RunComparisonRequestData $data): RunComparison
    {
        $primaryRun = $this->backtestRunRepository->findForAnalysis($data->primaryRunId);
        $secondaryRun = $data->secondaryRunId !== null
            ? $this->backtestRunRepository->findForAnalysis($data->secondaryRunId)
            : $this->resolveSecondaryRun($primaryRun, $data->comparisonScope);

        $comparisonPayload = $this->buildComparisonPayload($primaryRun, $secondaryRun, $data->comparisonScope);
        $classification = $this->classifier->classify($comparisonPayload);
        $comparisonPayload = array_merge($comparisonPayload, $classification);
        $comparisonPayload['health_flags'] = $this->runHealthService->determineFlags($comparisonPayload);

        return $this->runComparisonRepository->create([
            'id' => (string) Str::uuid(),
            'comparison_name' => sprintf(
                'backtest-%s-vs-%s',
                $primaryRun->id,
                $secondaryRun?->id ?? 'baseline-missing'
            ),
            'comparison_scope' => $data->comparisonScope,
            'primary_run_id' => $primaryRun->id,
            'secondary_run_id' => $secondaryRun?->id,
            'comparison_json' => $comparisonPayload,
        ])->load(['primaryRun', 'secondaryRun']);
    }

    public function resolveSecondaryRun(BacktestRun $primaryRun, string $scope): ?BacktestRun
    {
        return match ($scope) {
            ComparisonScopeType::BestHistorical->value => $this->backtestRunRepository->bestHistoricalComparableRun($primaryRun),
            ComparisonScopeType::ExplicitRun->value => null,
            default => $this->backtestRunRepository->previousComparableRun($primaryRun),
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function buildComparisonPayload(BacktestRun $primaryRun, ?BacktestRun $secondaryRun, string $scope): array
    {
        $primaryMetrics = $this->extractPrimaryMetrics($primaryRun);
        $secondaryMetrics = $secondaryRun ? $this->extractPrimaryMetrics($secondaryRun) : $this->emptyMetrics();
        $primaryStability = $this->extractStabilityMetrics($primaryRun);
        $secondaryStability = $secondaryRun ? $this->extractStabilityMetrics($secondaryRun) : $this->emptyStabilityMetrics();

        $deltaMetrics = [
            'delta_avg_hit_rate_top_10' => $primaryMetrics['avg_hit_rate_top_10'] - $secondaryMetrics['avg_hit_rate_top_10'],
            'delta_avg_hit_rate_top_20' => $primaryMetrics['avg_hit_rate_top_20'] - $secondaryMetrics['avg_hit_rate_top_20'],
            'delta_avg_precision_top_10' => $primaryMetrics['avg_precision_top_10'] - $secondaryMetrics['avg_precision_top_10'],
            'delta_avg_precision_top_20' => $primaryMetrics['avg_precision_top_20'] - $secondaryMetrics['avg_precision_top_20'],
            'delta_benchmark_avg_top_10' => $primaryMetrics['benchmark_avg_delta_top_10'] - $secondaryMetrics['benchmark_avg_delta_top_10'],
            'delta_benchmark_avg_top_20' => $primaryMetrics['benchmark_avg_delta_top_20'] - $secondaryMetrics['benchmark_avg_delta_top_20'],
            'delta_best_window_top_20' => $primaryStability['best_window_hit_rate_top_20'] - $secondaryStability['best_window_hit_rate_top_20'],
            'delta_worst_window_top_20' => $primaryStability['worst_window_hit_rate_top_20'] - $secondaryStability['worst_window_hit_rate_top_20'],
        ];

        $windowConsistencyRatio = $primaryStability['window_consistency_ratio'];
        $stabilityScore = round(
            max(0.0, min(1.0, ((1 - min(1.0, $primaryStability['window_spread'])) * 0.6) + ($windowConsistencyRatio * 0.4))),
            4
        );
        $confidenceScore = round(
            max(0.0, min(1.0, (
                max(0.0, min(1.0, (($deltaMetrics['delta_avg_hit_rate_top_20'] + $deltaMetrics['delta_benchmark_avg_top_20']) / 0.10))) * 0.45
                + ($stabilityScore * 0.35)
                + ($windowConsistencyRatio * 0.20)
            ))),
            4
        );

        return [
            'comparison_scope' => $scope,
            'comparison_reference' => $secondaryRun ? 'resolved' : 'missing',
            'primary_run_id' => $primaryRun->id,
            'secondary_run_id' => $secondaryRun?->id,
            'primary_metrics' => $primaryMetrics,
            'secondary_metrics' => $secondaryMetrics,
            'delta_metrics' => $deltaMetrics,
            'stability' => array_merge($primaryStability, [
                'secondary_window_spread' => $secondaryStability['window_spread'],
                'secondary_window_consistency_ratio' => $secondaryStability['window_consistency_ratio'],
                'stability_score' => $stabilityScore,
            ]),
            'confidence_score' => $confidenceScore,
            'benchmark_position' => [
                'primary' => Arr::only($primaryRun->benchmark_comparison ?? [], ['random_baseline', 'frequency_baseline', 'delay_baseline']),
                'secondary' => Arr::only($secondaryRun?->benchmark_comparison ?? [], ['random_baseline', 'frequency_baseline', 'delay_baseline']),
            ],
            'reference_hint' => $secondaryRun
                ? 'comparison_resolved'
                : 'no comparable baseline found for feature set and strategy',
        ];
    }

    /**
     * @return array<string, float|int>
     */
    private function extractPrimaryMetrics(BacktestRun $run): array
    {
        $metrics = $run->aggregate_metrics ?? [];

        return [
            'avg_hit_rate_top_10' => (float) ($metrics['avg_hit_rate_top_10'] ?? 0.0),
            'avg_hit_rate_top_20' => (float) ($metrics['avg_hit_rate_top_20'] ?? 0.0),
            'avg_precision_top_10' => (float) ($metrics['avg_precision_top_10'] ?? 0.0),
            'avg_precision_top_20' => (float) ($metrics['avg_precision_top_20'] ?? 0.0),
            'benchmark_avg_delta_top_10' => (float) ($metrics['benchmark_avg_delta_top_10'] ?? 0.0),
            'benchmark_avg_delta_top_20' => (float) ($metrics['benchmark_avg_delta_top_20'] ?? 0.0),
            'total_windows' => (int) ($metrics['total_windows'] ?? $run->windows->count()),
        ];
    }

    /**
     * @return array<string, float|int>
     */
    private function extractStabilityMetrics(BacktestRun $run): array
    {
        $windowRates = $run->windows
            ->map(static fn ($window) => (float) (($window->metrics ?? [])['hit_rate_top_20'] ?? 0.0))
            ->values();

        $benchmarkWins = $run->windows
            ->filter(static fn ($window) => (float) (($window->metrics ?? [])['benchmark_delta_top_20'] ?? 0.0) > 0.0)
            ->count();

        $count = max(1, $windowRates->count());
        $best = $windowRates->max() ?? 0.0;
        $worst = $windowRates->min() ?? 0.0;
        $average = $windowRates->avg() ?? 0.0;
        $spread = round($best - $worst, 4);
        $nearAverage = $windowRates
            ->filter(static fn ($rate) => abs($rate - $average) <= 0.10)
            ->count();

        return [
            'best_window_hit_rate_top_20' => round((float) $best, 4),
            'worst_window_hit_rate_top_20' => round((float) $worst, 4),
            'window_spread' => $spread,
            'window_consistency_ratio' => round((($benchmarkWins / $count) * 0.5) + (($nearAverage / $count) * 0.5), 4),
        ];
    }

    /**
     * @return array<string, float|int>
     */
    private function emptyMetrics(): array
    {
        return [
            'avg_hit_rate_top_10' => 0.0,
            'avg_hit_rate_top_20' => 0.0,
            'avg_precision_top_10' => 0.0,
            'avg_precision_top_20' => 0.0,
            'benchmark_avg_delta_top_10' => 0.0,
            'benchmark_avg_delta_top_20' => 0.0,
            'total_windows' => 0,
        ];
    }

    /**
     * @return array<string, float>
     */
    private function emptyStabilityMetrics(): array
    {
        return [
            'best_window_hit_rate_top_20' => 0.0,
            'worst_window_hit_rate_top_20' => 0.0,
            'window_spread' => 0.0,
            'window_consistency_ratio' => 0.0,
        ];
    }
}
